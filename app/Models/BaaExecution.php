<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasTenantScope;
use Database\Factories\BaaExecutionFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Append-only execution record for a clinic's HIPAA Business Associate Agreement.
 *
 * Captures ESIGN/UETA signature metadata, legal entity details, agreement text
 * hash, and async PDF generation status.
 */
class BaaExecution extends Model
{
    /** @use HasFactory<BaaExecutionFactory> */
    use HasFactory, HasTenantScope, HasUuids, SoftDeletes;

    public const METHOD_DIGITAL = 'digital';

    public const METHOD_MANUAL_UPLOAD = 'manual_upload';

    public const DOC_STATUS_PENDING = 'pending';

    public const DOC_STATUS_READY = 'ready';

    public const DOC_STATUS_FAILED = 'failed';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'baa_version',
        'baa_content_sha256',
        'execution_method',
        'legal_entity_name',
        'business_address',
        'signer_name',
        'signer_title',
        'signer_email',
        'typed_signature',
        'esign_consent_accepted',
        'authority_attested',
        'signed_at',
        'ip_address',
        'user_agent',
        'document_status',
        'document_path',
        'document_sha256',
        'document_error',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
            'esign_consent_accepted' => 'boolean',
            'authority_attested' => 'boolean',
            'document_path' => 'encrypted',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isDocumentReady(): bool
    {
        return $this->document_status === self::DOC_STATUS_READY && $this->document_path !== null;
    }
}
