<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name', 255);
            $table->string('mime_type', 150);
            $table->string('extension', 32);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('classification', 32)->default('internal');
            $table->string('status', 32)->default('quarantined');
            $table->unsignedBigInteger('current_version_id')->nullable()->index();
            $table->string('checksum_sha256', 64)->nullable();
            $table->boolean('legal_hold')->default(false);
            $table->json('metadata')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['tenant_id', 'id'], 'files_tenant_id_id_unique');
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'classification']);
            $table->index(['tenant_id', 'uploaded_by_user_id']);
        });

        Schema::create('file_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('organizations')->cascadeOnDelete();
            $table->unsignedBigInteger('file_id');
            $table->unsignedInteger('version_number');
            $table->string('storage_driver', 32);
            $table->string('storage_bucket', 120);
            $table->string('object_key', 512);
            $table->unsignedBigInteger('plaintext_size_bytes');
            $table->unsignedBigInteger('ciphertext_size_bytes');
            $table->string('checksum_sha256', 64);
            $table->text('encrypted_dek');
            $table->string('encryption_iv', 64);
            $table->string('encryption_tag', 64);
            $table->string('encryption_algorithm', 32)->default('AES-256-GCM');
            $table->string('kms_key_id', 255);
            $table->string('scan_status', 32)->default('pending');
            $table->boolean('is_quarantined')->default(true);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'id'], 'file_versions_tenant_id_id_unique');
            $table->unique(['tenant_id', 'file_id', 'version_number'], 'file_versions_tenant_file_version_unique');
            $table->unique(['storage_bucket', 'object_key'], 'file_versions_bucket_key_unique');
            $table->foreign(['tenant_id', 'file_id'], 'file_versions_tenant_file_fk')
                ->references(['tenant_id', 'id'])
                ->on('files')
                ->cascadeOnDelete();
        });

        Schema::create('file_upload_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('session_uuid')->unique();
            $table->foreignId('tenant_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('expected_size_bytes');
            $table->string('classification', 32)->default('internal');
            $table->string('status', 32)->default('initiated');
            $table->unsignedBigInteger('file_id')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'expires_at']);
        });

        Schema::create('file_scan_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('organizations')->cascadeOnDelete();
            $table->unsignedBigInteger('file_version_id');
            $table->string('scanner', 64);
            $table->string('status', 32);
            $table->string('engine_version', 64)->nullable();
            $table->string('threat_name', 255)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('scanned_at');
            $table->timestamps();

            $table->index(['tenant_id', 'file_version_id']);
            $table->foreign(['tenant_id', 'file_version_id'], 'file_scan_results_tenant_version_fk')
                ->references(['tenant_id', 'id'])
                ->on('file_versions')
                ->cascadeOnDelete();
        });

        Schema::create('file_resource_associations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('organizations')->cascadeOnDelete();
            $table->unsignedBigInteger('file_id');
            $table->string('module_code', 64);
            $table->string('resource_type', 100);
            $table->string('resource_id', 100);
            $table->foreignId('linked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['tenant_id', 'file_id', 'module_code', 'resource_type', 'resource_id'],
                'file_resource_assoc_unique'
            );
            $table->index(['tenant_id', 'module_code', 'resource_type', 'resource_id'], 'file_resource_lookup_idx');
            $table->foreign(['tenant_id', 'file_id'], 'file_resource_assoc_tenant_file_fk')
                ->references(['tenant_id', 'id'])
                ->on('files')
                ->cascadeOnDelete();
        });

        Schema::create('file_shares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('organizations')->cascadeOnDelete();
            $table->unsignedBigInteger('file_id');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->unsignedInteger('max_downloads')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'file_id']);
            $table->foreign(['tenant_id', 'file_id'], 'file_shares_tenant_file_fk')
                ->references(['tenant_id', 'id'])
                ->on('files')
                ->cascadeOnDelete();
        });

        Schema::create('file_access_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('organizations')->cascadeOnDelete();
            $table->unsignedBigInteger('file_id')->nullable();
            $table->unsignedBigInteger('file_version_id')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 64);
            $table->string('outcome', 32);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');

            $table->index(['tenant_id', 'file_id', 'created_at']);
            $table->index(['tenant_id', 'action', 'outcome']);
        });

        Schema::create('file_retention_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('classification', 32);
            $table->unsignedInteger('retention_days');
            $table->boolean('auto_purge')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'classification'], 'file_retention_tenant_class_unique');
        });

        Schema::create('file_deletion_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('organizations')->cascadeOnDelete();
            $table->unsignedBigInteger('file_id');
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('pending');
            $table->string('reason', 500)->nullable();
            $table->timestamp('scheduled_purge_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->foreign(['tenant_id', 'file_id'], 'file_deletion_tenant_file_fk')
                ->references(['tenant_id', 'id'])
                ->on('files')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_deletion_requests');
        Schema::dropIfExists('file_retention_policies');
        Schema::dropIfExists('file_access_logs');
        Schema::dropIfExists('file_shares');
        Schema::dropIfExists('file_resource_associations');
        Schema::dropIfExists('file_scan_results');
        Schema::dropIfExists('file_upload_sessions');
        Schema::dropIfExists('file_versions');
        Schema::dropIfExists('files');
    }
};
