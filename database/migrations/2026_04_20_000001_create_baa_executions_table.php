<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only record of executed HIPAA Business Associate Agreements (digital & manual).
 *
 * Defense-in-depth: protected by PostgreSQL Row-Level Security matching tenant_id
 * (or sentinel 'all' for super-admin queries). No-op on SQLite/MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baa_executions', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('baa_version', 32);
            $table->string('baa_content_sha256', 64)->nullable();
            $table->string('execution_method', 32)->default('digital');

            $table->string('legal_entity_name', 255);
            $table->text('business_address');
            $table->string('signer_name', 255);
            $table->string('signer_title', 255);
            $table->string('signer_email', 255);
            $table->string('typed_signature', 255)->nullable();

            $table->boolean('esign_consent_accepted')->default(false);
            $table->boolean('authority_attested')->default(false);

            $table->timestamp('signed_at');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->string('document_status', 32)->default('pending');
            // Application-encrypted private disk path; never expose directly in API responses.
            $table->text('document_path')->nullable();
            $table->string('document_sha256', 64)->nullable();
            $table->text('document_error')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'signed_at'], 'idx_baa_executions_tenant_signed');
            $table->index(['tenant_id', 'document_status'], 'idx_baa_executions_status');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE baa_executions ENABLE ROW LEVEL SECURITY');
            DB::statement('DROP POLICY IF EXISTS tenant_isolation ON baa_executions');
            DB::statement(<<<'SQL'
                CREATE POLICY tenant_isolation ON baa_executions
                    USING (
                        current_setting('app.current_tenant_id', true) = 'all'
                        OR tenant_id::text = current_setting('app.current_tenant_id', true)
                    )
                    WITH CHECK (
                        current_setting('app.current_tenant_id', true) = 'all'
                        OR tenant_id::text = current_setting('app.current_tenant_id', true)
                    )
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql' && Schema::hasTable('baa_executions')) {
            DB::statement('DROP POLICY IF EXISTS tenant_isolation ON baa_executions');
            DB::statement('ALTER TABLE baa_executions DISABLE ROW LEVEL SECURITY');
        }

        Schema::dropIfExists('baa_executions');
    }
};
