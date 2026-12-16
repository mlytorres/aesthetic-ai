<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\GenerateBaaDocumentJob;
use App\Models\BaaExecution;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelPdf\Facades\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Manages HIPAA Business Associate Agreement (BAA) templates, digital ESIGN/UETA
 * execution, countersigned PDF generation, and audit-logged downloads.
 */
class BaaService
{
    public function __construct(
        private readonly AuditLog $auditLog,
    ) {}

    public function currentVersion(): string
    {
        return (string) config('baa.current_version', '1.0');
    }

    public function storageDisk(): string
    {
        return (string) config('baa.storage_disk', 'local');
    }

    public function templateViewName(?string $version = null): string
    {
        $resolved = $version ?? $this->currentVersion();

        return match ($resolved) {
            '1.0', 'v1' => 'legal.baa.v1',
            default => 'legal.baa.v1',
        };
    }

    /**
     * Render the standard BAA agreement HTML for in-app review.
     */
    public function renderTemplateHtml(
        Tenant $tenant,
        ?string $legalEntityName = null,
        ?string $businessAddress = null,
    ): string {
        $ba = config('baa.business_associate');

        return view($this->templateViewName(), [
            'version' => $this->currentVersion(),
            'coveredEntityName' => $legalEntityName ?: $tenant->name,
            'coveredEntityAddress' => $businessAddress ?: '[Clinic Business Address Entered Below]',
            'businessAssociateName' => $ba['legal_name'],
            'businessAssociateAddress' => $ba['address'],
            'effectiveDate' => now()->utc()->toDateString(),
        ])->render();
    }

    /**
     * Deterministic SHA-256 fingerprint of the canonical BAA template text.
     */
    public function canonicalTemplateHash(?string $version = null): string
    {
        $ba = config('baa.business_associate');

        $canonical = view($this->templateViewName($version), [
            'version' => $version ?? $this->currentVersion(),
            'coveredEntityName' => '{{COVERED_ENTITY_NAME}}',
            'coveredEntityAddress' => '{{COVERED_ENTITY_ADDRESS}}',
            'businessAssociateName' => $ba['legal_name'],
            'businessAssociateAddress' => $ba['address'],
            'effectiveDate' => (string) config('baa.effective_date', '2026-01-01'),
        ])->render();

        return hash('sha256', preg_replace('/\s+/', ' ', trim(strip_tags($canonical))) ?? '');
    }

    /**
     * Execute a binding digital BAA for the given clinic and unlock intake immediately.
     *
     * @param  array{
     *     legal_entity_name: string,
     *     business_address: string,
     *     signer_name: string,
     *     signer_title: string,
     *     typed_signature: string,
     * }  $validated
     */
    public function executeDigitalBaa(
        Tenant $tenant,
        User $signer,
        array $validated,
        ?string $ipAddress,
        ?string $userAgent,
    ): BaaExecution {
        $version = $this->currentVersion();
        $contentHash = $this->canonicalTemplateHash($version);
        $signedAt = now();

        /** @var BaaExecution $execution */
        $execution = DB::transaction(function () use (
            $tenant,
            $signer,
            $validated,
            $ipAddress,
            $userAgent,
            $version,
            $contentHash,
            $signedAt,
        ): BaaExecution {
            $record = BaaExecution::create([
                'tenant_id' => $tenant->id,
                'user_id' => $signer->id,
                'baa_version' => $version,
                'baa_content_sha256' => $contentHash,
                'execution_method' => BaaExecution::METHOD_DIGITAL,
                'legal_entity_name' => trim($validated['legal_entity_name']),
                'business_address' => trim($validated['business_address']),
                'signer_name' => trim($validated['signer_name']),
                'signer_title' => trim($validated['signer_title']),
                'signer_email' => $signer->email,
                'typed_signature' => trim($validated['typed_signature']),
                'esign_consent_accepted' => true,
                'authority_attested' => true,
                'signed_at' => $signedAt,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'document_status' => BaaExecution::DOC_STATUS_PENDING,
            ]);

            $tenant->update([
                'baa_signed_at' => $signedAt,
            ]);

            return $record;
        });

        $this->auditLog->record('baa.executed', $execution, [
            'baa_version' => $version,
            'execution_method' => BaaExecution::METHOD_DIGITAL,
            'signer_title' => $execution->signer_title,
        ]);

        GenerateBaaDocumentJob::dispatch($tenant->id, $execution->id)->afterCommit();

        return $execution;
    }

    /**
     * Render the countersigned BAA PDF bytes via spatie/laravel-pdf.
     */
    public function renderPdfBytes(BaaExecution $execution): string
    {
        $execution->loadMissing('tenant');

        return Pdf::view('pdf.baa-executed', [
            'execution' => $execution,
            'tenant' => $execution->tenant,
            'businessAssociate' => config('baa.business_associate'),
        ])
            ->format('letter')
            ->generatePdfContent();
    }

    /**
     * Generate, hash, encrypt/store, and link the countersigned BAA PDF.
     */
    public function generateAndStoreDocument(BaaExecution $execution): BaaExecution
    {
        $execution->loadMissing('tenant');

        $pdfBytes = $this->renderPdfBytes($execution);
        $sha256 = hash('sha256', $pdfBytes);

        $path = sprintf(
            'baa-documents/%s/baa-v%s-%s.pdf',
            $execution->tenant_id,
            str_replace('.', '_', $execution->baa_version),
            $execution->id,
        );

        $disk = $this->storageDisk();
        Storage::disk($disk)->put($path, $pdfBytes, $this->storageOptions($disk));

        $execution->update([
            'document_path' => $path,
            'document_sha256' => $sha256,
            'document_status' => BaaExecution::DOC_STATUS_READY,
            'document_error' => null,
        ]);

        $execution->tenant->update([
            'baa_document_path' => $path,
        ]);

        $this->auditLog->recordSystem('baa.document.generated', $execution, [
            'baa_version' => $execution->baa_version,
            'document_sha256' => $sha256,
        ]);

        return $execution->refresh();
    }

    /**
     * Resolve the storage disk where an existing BAA document resides.
     */
    public function resolveDiskForPath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $configuredDisk = $this->storageDisk();
        if (Storage::disk($configuredDisk)->exists($path)) {
            return $configuredDisk;
        }

        if ($configuredDisk !== 'local' && Storage::disk('local')->exists($path)) {
            return 'local';
        }

        return null;
    }

    /**
     * Stream the executed BAA PDF to an authorized user and record an audit event.
     */
    public function downloadDocument(Tenant $tenant, ?BaaExecution $execution = null): StreamedResponse
    {
        $path = $execution?->document_path ?? $tenant->baa_document_path;
        $disk = $this->resolveDiskForPath($path);

        abort_if($path === null || $disk === null, 404);

        $this->auditLog->record('baa.document.downloaded', $execution ?? $tenant, [
            'baa_version' => $execution?->baa_version,
        ]);

        return Storage::disk($disk)->download(
            $path,
            'baa-'.$tenant->slug.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * Structured BAA summary passed to onboarding wizard and clinic settings.
     *
     * @return array<string, mixed>
     */
    public function summaryForTenant(Tenant $tenant, User $actor): array
    {
        $latest = $tenant->latestBaaExecution()->first();
        $documentPath = $latest?->document_path ?? $tenant->baa_document_path;
        $hasDocument = $this->resolveDiskForPath($documentPath) !== null;

        return [
            'executed' => $tenant->hasExecutedBaa(),
            'baa_signed_at' => $tenant->baa_signed_at?->toIso8601String(),
            'baa_signed_date' => $tenant->baa_signed_at?->toDateString(),
            'current_version' => $this->currentVersion(),
            'intake_enforced' => (bool) config('security.require_baa_for_intake_submissions', true),
            'can_sign' => $actor->isOwner() && $actor->hasVerifiedEmail(),
            'execution' => $latest ? [
                'id' => $latest->id,
                'baa_version' => $latest->baa_version,
                'execution_method' => $latest->execution_method,
                'legal_entity_name' => $latest->legal_entity_name,
                'business_address' => $latest->business_address,
                'signer_name' => $latest->signer_name,
                'signer_title' => $latest->signer_title,
                'signer_email' => $latest->signer_email,
                'signed_at' => $latest->signed_at->toIso8601String(),
                'document_status' => $latest->document_status,
                'document_sha256' => $latest->document_sha256,
                'document_error' => $latest->document_error,
                'has_document' => $hasDocument,
            ] : ($tenant->hasExecutedBaa() ? [
                'id' => null,
                'baa_version' => $this->currentVersion(),
                'execution_method' => BaaExecution::METHOD_MANUAL_UPLOAD,
                'legal_entity_name' => $tenant->name,
                'business_address' => null,
                'signer_name' => null,
                'signer_title' => null,
                'signer_email' => null,
                'signed_at' => $tenant->baa_signed_at?->toIso8601String(),
                'document_status' => $hasDocument ? BaaExecution::DOC_STATUS_READY : BaaExecution::DOC_STATUS_PENDING,
                'document_sha256' => null,
                'document_error' => null,
                'has_document' => $hasDocument,
            ] : null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function storageOptions(string $disk): array
    {
        if ($disk === 's3' && app()->environment('production')) {
            return [
                'ServerSideEncryption' => 'aws:kms',
                'ContentType' => 'application/pdf',
                'ACL' => 'private',
            ];
        }

        return [];
    }
}
