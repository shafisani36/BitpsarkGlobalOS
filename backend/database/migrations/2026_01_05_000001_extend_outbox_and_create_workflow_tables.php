<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outbox_messages', function (Blueprint $table) {
            $table->string('producer', 64)->default('platform')->after('event_version');
            $table->uuid('correlation_id')->nullable()->after('aggregate_id')->index();
            $table->uuid('causation_id')->nullable()->after('correlation_id');
            $table->json('metadata')->nullable()->after('payload');
        });

        Schema::create('workflow_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100);
            $table->unsignedInteger('version')->default(1);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->json('steps');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['key', 'version']);
        });

        Schema::create('workflow_instances', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('workflow_definition_id')->constrained('workflow_definitions')->restrictOnDelete();
            $table->unsignedInteger('definition_version');
            $table->string('business_key', 120)->nullable()->index();
            $table->string('state', 32)->default('pending')->index();
            $table->unsignedSmallInteger('current_step_order')->default(0);
            $table->unsignedBigInteger('initiated_by_user_id')->nullable();
            $table->uuid('correlation_id')->nullable()->index();
            $table->json('context')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'state']);
        });

        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->cascadeOnDelete();
            $table->unsignedSmallInteger('step_order');
            $table->string('step_key', 100);
            $table->string('handler_key', 120);
            $table->string('status', 32)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('idempotency_key', 150)->unique();
            $table->json('input')->nullable();
            $table->json('output')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['workflow_instance_id', 'step_order']);
        });

        Schema::create('workflow_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->cascadeOnDelete();
            $table->foreignId('workflow_step_id')->constrained('workflow_steps')->cascadeOnDelete();
            $table->string('required_permission', 150);
            $table->boolean('prevent_self_approval')->default(true);
            $table->string('status', 32)->default('pending')->index();
            $table->unsignedBigInteger('decided_by_user_id')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_approvals');
        Schema::dropIfExists('workflow_steps');
        Schema::dropIfExists('workflow_instances');
        Schema::dropIfExists('workflow_definitions');

        Schema::table('outbox_messages', function (Blueprint $table) {
            $table->dropColumn(['producer', 'correlation_id', 'causation_id', 'metadata']);
        });
    }
};
