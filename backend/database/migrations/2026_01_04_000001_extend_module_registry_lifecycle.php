<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->string('version', 50);
            $table->string('release_status', 32)->default('published')->index();
            $table->string('platform_constraint', 50)->default('^1.0');
            $table->json('manifest')->nullable();
            $table->timestamps();

            $table->unique(['module_id', 'version']);
        });

        Schema::create('module_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_version_id')->constrained('module_versions')->cascadeOnDelete();
            $table->string('dependency_code', 100);
            $table->string('type', 24)->default('required');
            $table->string('version_constraint', 50)->default('^1.0');
            $table->timestamps();

            $table->unique(['module_version_id', 'dependency_code']);
        });

        Schema::table('organization_modules', function (Blueprint $table) {
            $table->foreignId('module_version_id')->nullable()->after('module_name')->constrained('module_versions')->nullOnDelete();
            $table->string('health_status', 32)->default('unknown')->after('status');
            $table->timestamp('installed_at')->nullable()->after('activated_at');
            $table->timestamp('enabled_at')->nullable()->after('installed_at');
            $table->timestamp('disabled_at')->nullable()->after('enabled_at');
            $table->timestamp('suspended_at')->nullable()->after('disabled_at');
            $table->timestamp('uninstalled_at')->nullable()->after('suspended_at');
        });

        Schema::create('module_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('module_name', 100)->index();
            $table->string('operation_type', 32)->index();
            $table->string('from_status', 32)->nullable();
            $table->string('target_status', 32);
            $table->string('status', 32)->default('pending')->index();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 120);
            $table->uuid('correlation_id')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'idempotency_key']);
            $table->index(['organization_id', 'module_name', 'status']);
        });

        Schema::create('module_operation_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operation_id')->constrained('module_operations')->cascadeOnDelete();
            $table->string('step_code', 64);
            $table->string('status', 32)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['operation_id', 'step_code']);
        });

        Schema::create('module_health_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('module_name', 100)->index();
            $table->string('check_type', 64);
            $table->string('status', 32)->default('unknown');
            $table->json('diagnostics')->nullable();
            $table->timestamp('checked_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_health_checks');
        Schema::dropIfExists('module_operation_steps');
        Schema::dropIfExists('module_operations');

        Schema::table('organization_modules', function (Blueprint $table) {
            $table->dropConstrainedForeignId('module_version_id');
            $table->dropColumn([
                'health_status',
                'installed_at',
                'enabled_at',
                'disabled_at',
                'suspended_at',
                'uninstalled_at',
            ]);
        });

        Schema::dropIfExists('module_dependencies');
        Schema::dropIfExists('module_versions');
    }
};
