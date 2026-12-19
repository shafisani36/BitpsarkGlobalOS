<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('plan_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('billing_interval', 16)->default('monthly');
            $table->unsignedBigInteger('price_minor')->default(0);
            $table->string('currency', 8)->default('USD');
            $table->unsignedSmallInteger('trial_days')->default(14);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->unique(['plan_id', 'version']);
        });

        Schema::create('plan_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_version_id')->constrained('plan_versions')->cascadeOnDelete();
            $table->string('capability', 120);
            $table->string('type', 16)->default('boolean');
            $table->string('value', 120);
            $table->timestamps();

            $table->unique(['plan_version_id', 'capability']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('plan_version_id')->constrained('plan_versions')->restrictOnDelete();
            $table->string('status', 32)->default('trialing')->index();
            $table->string('provider', 64)->default('internal');
            $table->string('external_subscription_id', 120)->nullable()->index();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->unsignedBigInteger('plan_version_id');
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('reason')->nullable();
            $table->timestamp('occurred_at')->index();
        });

        Schema::create('organization_entitlement_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('capability', 120);
            $table->string('type', 16)->default('boolean');
            $table->string('value', 120);
            $table->foreignId('granted_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('reason')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['organization_id', 'capability']);
        });

        Schema::create('usage_aggregates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('metric', 100);
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedBigInteger('used')->default(0);
            $table->unsignedBigInteger('reserved')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'metric', 'period_start']);
        });

        Schema::create('usage_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('metric', 100)->index();
            $table->string('idempotency_key', 120);
            $table->bigInteger('amount');
            $table->string('status', 24)->default('committed');
            $table->timestamp('occurred_at')->index();
            $table->timestamps();

            $table->unique(['organization_id', 'idempotency_key']);
        });

        Schema::create('billing_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 64);
            $table->string('external_event_id', 150);
            $table->string('event_type', 120)->index();
            $table->unsignedBigInteger('organization_id')->nullable()->index();
            $table->json('payload');
            $table->string('status', 32)->default('pending')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'external_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_events');
        Schema::dropIfExists('usage_events');
        Schema::dropIfExists('usage_aggregates');
        Schema::dropIfExists('organization_entitlement_overrides');
        Schema::dropIfExists('subscription_history');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plan_entitlements');
        Schema::dropIfExists('plan_versions');
        Schema::dropIfExists('plans');
    }
};
