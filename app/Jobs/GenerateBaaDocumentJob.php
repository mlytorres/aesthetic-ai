<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\BaaExecutedMail;
use App\Models\BaaExecution;
use App\Models\Tenant;
use App\Services\BaaService;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Renders, hashes, and persists the countersigned BAA PDF asynchronously,
 * then emails the executed copy to the signing Owner and compliance mailbox.
 */
class GenerateBaaDocumentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [15, 60, 180];

    public int $timeout = 120;

    public function __construct(
        public readonly string $tenantId,
        public readonly string $baaExecutionId,
    ) {}

    public function handle(BaaService $baaService, TenantContext $tenantContext): void
    {
        $tenant = Tenant::withTrashed()->find($this->tenantId);

        if (! $tenant instanceof Tenant) {
            return;
        }

        $tenantContext->set($tenant);

        try {
            $execution = BaaExecution::find($this->baaExecutionId);

            if (! $execution instanceof BaaExecution) {
                return;
            }

            $updated = $baaService->generateAndStoreDocument($execution);

            Mail::to($updated->signer_email)->queue(new BaaExecutedMail($updated, $tenant));

            $complianceEmail = config('baa.business_associate.compliance_email');
            if (is_string($complianceEmail) && $complianceEmail !== '' && strcasecmp($complianceEmail, $updated->signer_email) !== 0) {
                Mail::to($complianceEmail)->queue(new BaaExecutedMail($updated, $tenant));
            }
        } finally {
            $tenantContext->clear();
        }
    }

    public function failed(Throwable $exception): void
    {
        $tenantContext = app(TenantContext::class);
        $tenant = Tenant::withTrashed()->find($this->tenantId);

        if ($tenant instanceof Tenant) {
            $tenantContext->set($tenant);

            try {
                $execution = BaaExecution::find($this->baaExecutionId);

                if ($execution instanceof BaaExecution) {
                    $execution->update([
                        'document_status' => BaaExecution::DOC_STATUS_FAILED,
                        'document_error' => Str::limit($exception->getMessage(), 500),
                    ]);
                }
            } finally {
                $tenantContext->clear();
            }
        }

        Log::warning('GenerateBaaDocumentJob failed', [
            'tenant_id' => $this->tenantId,
            'baa_execution_id' => $this->baaExecutionId,
            'error' => Str::limit($exception->getMessage(), 200),
        ]);
    }
}
