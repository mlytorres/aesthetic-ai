<?php

declare(strict_types=1);

use App\Jobs\GenerateBaaDocumentJob;
use App\Mail\BaaExecutedMail;
use App\Models\AuditLogEntry;
use App\Models\BaaExecution;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\BaaService;
use App\Services\TenantContext;
use Database\Seeders\ProcedureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function validBaaPayload(string $signerName = 'Dr. Jane Smith'): array
{
    return [
        'legal_entity_name' => 'Miami Aesthetic Center PLLC',
        'business_address' => '1200 Brickell Ave, Suite 400, Miami, FL 33131',
        'signer_name' => $signerName,
        'signer_title' => 'Medical Director',
        'typed_signature' => $signerName,
        'esign_consent_accepted' => true,
        'authority_attested' => true,
    ];
}

test('verified clinic owner can digitally execute BAA, unlock intake immediately, and queue PDF job', function (): void {
    Queue::fake();
    config(['security.require_baa_for_intake_submissions' => true]);
    $this->seed(ProcedureSeeder::class);

    $tenant = Tenant::factory()->create([
        'settings' => ['procedures_enabled' => ['bbl']],
        'baa_signed_at' => null,
    ]);
    $owner = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => User::ROLE_OWNER,
        'name' => 'Dr. Jane Smith',
        'email' => 'jane@miamiaesthetics.com',
    ]);

    app(TenantContext::class)->set($tenant);

    // Intake is initially blocked.
    $this->withHeaders(['X-Clinic-ID' => $tenant->id])
        ->postJson(route('intake.evaluations.store'), ['procedure_slug' => 'bbl'])
        ->assertForbidden()
        ->assertJson(['reason' => 'baa_required']);

    // Owner executes BAA digitally.
    $this->actingAs($owner)
        ->post(route('onboarding.baa.execute'), validBaaPayload('Dr. Jane Smith'))
        ->assertRedirect();

    $tenant->refresh();
    $execution = BaaExecution::where('tenant_id', $tenant->id)->first();

    expect($tenant->hasExecutedBaa())->toBeTrue()
        ->and($execution)->not->toBeNull()
        ->and($execution->user_id)->toBe($owner->id)
        ->and($execution->baa_version)->toBe('1.0')
        ->and($execution->execution_method)->toBe(BaaExecution::METHOD_DIGITAL)
        ->and($execution->legal_entity_name)->toBe('Miami Aesthetic Center PLLC')
        ->and($execution->signer_email)->toBe('jane@miamiaesthetics.com')
        ->and($execution->esign_consent_accepted)->toBeTrue()
        ->and($execution->authority_attested)->toBeTrue()
        ->and($execution->baa_content_sha256)->toHaveLength(64)
        ->and($execution->document_status)->toBe(BaaExecution::DOC_STATUS_PENDING);

    // Audit log recorded.
    expect(
        AuditLogEntry::where('tenant_id', $tenant->id)
            ->where('action', 'baa.executed')
            ->where('subject_id', $execution->id)
            ->exists()
    )->toBeTrue();

    // PDF job queued.
    Queue::assertPushed(GenerateBaaDocumentJob::class, function (GenerateBaaDocumentJob $job) use ($tenant, $execution): bool {
        return $job->tenantId === $tenant->id && $job->baaExecutionId === $execution->id;
    });

    // Intake is now unlocked immediately.
    $this->withHeaders(['X-Clinic-ID' => $tenant->id])
        ->postJson(route('intake.evaluations.store'), ['procedure_slug' => 'bbl'])
        ->assertCreated();
});

test('digital BAA execution validates signature match and consent checkboxes', function (): void {
    $tenant = Tenant::factory()->create(['baa_signed_at' => null]);
    $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_OWNER]);
    app(TenantContext::class)->set($tenant);

    $this->actingAs($owner)
        ->post(route('onboarding.baa.execute'), [
            'legal_entity_name' => 'Test Clinic LLC',
            'business_address' => '100 Main St, Miami, FL',
            'signer_name' => 'Dr. Jane Smith',
            'signer_title' => 'Owner',
            'typed_signature' => 'Someone Else',
            'esign_consent_accepted' => false,
            'authority_attested' => false,
        ])
        ->assertSessionHasErrors([
            'typed_signature',
            'esign_consent_accepted',
            'authority_attested',
        ]);
});

test('admin and coordinator cannot execute digital BAA', function (): void {
    $tenant = Tenant::factory()->create(['baa_signed_at' => null]);
    app(TenantContext::class)->set($tenant);

    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_ADMIN]);
    $coordinator = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_COORDINATOR]);

    $this->actingAs($admin)
        ->post(route('onboarding.baa.execute'), validBaaPayload())
        ->assertForbidden();

    $this->actingAs($coordinator)
        ->post(route('onboarding.baa.execute'), validBaaPayload())
        ->assertForbidden();
});

test('GenerateBaaDocumentJob renders, stores encrypted PDF path, computes SHA-256, and queues email', function (): void {
    Storage::fake('local');
    Mail::fake();

    $tenant = Tenant::factory()->withBaa()->create();
    $owner = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => User::ROLE_OWNER,
        'email' => 'owner@clinic.com',
    ]);
    $execution = BaaExecution::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $owner->id,
        'signer_email' => $owner->email,
        'document_status' => BaaExecution::DOC_STATUS_PENDING,
    ]);

    // Verify the PDF Blade template renders cleanly with execution metadata.
    $renderedHtml = view('pdf.baa-executed', [
        'execution' => $execution,
        'tenant' => $tenant,
        'businessAssociate' => config('baa.business_associate'),
    ])->render();

    expect($renderedHtml)
        ->toContain($execution->legal_entity_name)
        ->toContain($execution->signer_name)
        ->toContain('ESIGN / UETA');

    // Swap PDF rendering step so the test does not hit external Chromium/Cloudflare.
    $partial = Mockery::mock(BaaService::class, [app(AuditLog::class)])->makePartial();
    $partial->shouldReceive('renderPdfBytes')
        ->once()
        ->andReturn('%PDF-1.4 countersigned-baa-bytes');
    app()->instance(BaaService::class, $partial);

    $job = new GenerateBaaDocumentJob($tenant->id, $execution->id);
    $job->handle(app(BaaService::class), app(TenantContext::class));

    app(TenantContext::class)->set($tenant);
    $execution->refresh();
    $tenant->refresh();

    expect($execution->document_status)->toBe(BaaExecution::DOC_STATUS_READY)
        ->and($execution->document_path)->not->toBeNull()
        ->and($execution->document_sha256)->toBe(hash('sha256', '%PDF-1.4 countersigned-baa-bytes'))
        ->and($tenant->baa_document_path)->toBe($execution->document_path)
        ->and(Storage::disk('local')->exists($execution->document_path))->toBeTrue();

    Mail::assertQueued(BaaExecutedMail::class, function (BaaExecutedMail $mail) use ($owner): bool {
        return $mail->hasTo($owner->email);
    });

    expect(
        AuditLogEntry::where('tenant_id', $tenant->id)
            ->where('action', 'baa.document.generated')
            ->exists()
    )->toBeTrue();
});

test('failed BAA document job records failure and admin can retry generation', function (): void {
    Queue::fake();

    $tenant = Tenant::factory()->withBaa()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_ADMIN]);
    $execution = BaaExecution::factory()->create([
        'tenant_id' => $tenant->id,
        'document_status' => BaaExecution::DOC_STATUS_PENDING,
    ]);

    $job = new GenerateBaaDocumentJob($tenant->id, $execution->id);
    $job->failed(new RuntimeException('Cloudflare PDF timeout'));

    $execution->refresh();
    expect($execution->document_status)->toBe(BaaExecution::DOC_STATUS_FAILED)
        ->and($execution->document_error)->toContain('Cloudflare PDF timeout');

    app(TenantContext::class)->set($tenant);

    $this->actingAs($admin)
        ->post(route('onboarding.baa.retry'))
        ->assertRedirect();

    $execution->refresh();
    expect($execution->document_status)->toBe(BaaExecution::DOC_STATUS_PENDING)
        ->and($execution->document_error)->toBeNull();

    Queue::assertPushed(GenerateBaaDocumentJob::class);
});

test('owner and admin can download executed BAA PDF while cross-tenant access is blocked', function (): void {
    Storage::fake('local');

    $tenantA = Tenant::factory()->withBaa()->create(['slug' => 'clinic-alpha']);
    $ownerA = User::factory()->create(['tenant_id' => $tenantA->id, 'role' => User::ROLE_OWNER]);
    $adminA = User::factory()->create(['tenant_id' => $tenantA->id, 'role' => User::ROLE_ADMIN]);

    $pathA = "baa-documents/{$tenantA->id}/baa-v1_0.pdf";
    Storage::disk('local')->put($pathA, '%PDF-1.4 alpha');

    $executionA = BaaExecution::factory()->ready($pathA)->create([
        'tenant_id' => $tenantA->id,
        'user_id' => $ownerA->id,
    ]);
    $tenantA->update(['baa_document_path' => $pathA]);

    // Tenant B admin must NOT access Tenant A's document.
    $tenantB = Tenant::factory()->withBaa()->create(['slug' => 'clinic-beta']);
    $adminB = User::factory()->create(['tenant_id' => $tenantB->id, 'role' => User::ROLE_ADMIN]);

    app(TenantContext::class)->set($tenantB);
    $this->actingAs($adminB)
        ->get(route('clinic.settings.baa.download'))
        ->assertNotFound();

    // Tenant A owner & admin can download and audit log records the download.
    app(TenantContext::class)->set($tenantA);
    $this->actingAs($ownerA)
        ->get(route('onboarding.baa.download'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($adminA)
        ->get(route('clinic.settings.baa.download'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect(
        AuditLogEntry::where('tenant_id', $tenantA->id)
            ->where('action', 'baa.document.downloaded')
            ->where('subject_id', $executionA->id)
            ->count()
    )->toBe(2);
});
