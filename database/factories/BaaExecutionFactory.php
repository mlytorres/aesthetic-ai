<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BaaExecution;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BaaExecution>
 */
class BaaExecutionFactory extends Factory
{
    protected $model = BaaExecution::class;

    public function definition(): array
    {
        $signerName = fake()->name();

        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => User::factory(),
            'baa_version' => '1.0',
            'baa_content_sha256' => hash('sha256', 'baa-template-v1'),
            'execution_method' => BaaExecution::METHOD_DIGITAL,
            'legal_entity_name' => fake()->company().' LLC',
            'business_address' => fake()->address(),
            'signer_name' => $signerName,
            'signer_title' => 'Medical Director',
            'signer_email' => fake()->safeEmail(),
            'typed_signature' => $signerName,
            'esign_consent_accepted' => true,
            'authority_attested' => true,
            'signed_at' => now(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'SymetriHealth-Test/1.0',
            'document_status' => BaaExecution::DOC_STATUS_PENDING,
            'document_path' => null,
            'document_sha256' => null,
            'document_error' => null,
        ];
    }

    public function ready(?string $path = null): static
    {
        return $this->state(fn (array $attributes) => [
            'document_status' => BaaExecution::DOC_STATUS_READY,
            'document_path' => $path ?? 'baa-documents/'.($attributes['tenant_id'] ?? 'tenant').'/baa-v1_0.pdf',
            'document_sha256' => hash('sha256', '%PDF-1.4 ready'),
            'document_error' => null,
        ]);
    }

    public function failed(string $error = 'PDF rendering timed out'): static
    {
        return $this->state([
            'document_status' => BaaExecution::DOC_STATUS_FAILED,
            'document_error' => $error,
        ]);
    }

    public function manualUpload(): static
    {
        return $this->state([
            'execution_method' => BaaExecution::METHOD_MANUAL_UPLOAD,
            'typed_signature' => null,
        ]);
    }
}
