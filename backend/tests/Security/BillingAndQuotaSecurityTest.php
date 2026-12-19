<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Kernel\Identity\Application\Services\OrganizationLifecycleService;
use App\Kernel\Subscription\Application\Services\BillingWebhookService;
use App\Kernel\Subscription\Application\Services\SubscriptionLifecycleService;
use App\Kernel\Subscription\Application\Services\UsageMeteringService;
use App\Kernel\Subscription\Domain\Contracts\BillingProviderInterface;
use App\Kernel\Subscription\Domain\Enums\SubscriptionStatus;
use App\Kernel\Subscription\Infrastructure\Models\Plan;
use App\Kernel\Subscription\Infrastructure\Models\PlanEntitlement;
use App\Kernel\Subscription\Infrastructure\Models\PlanVersion;
use App\Kernel\Subscription\Infrastructure\Providers\HmacBillingProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class BillingAndQuotaSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_quota_consumption_is_idempotent_and_enforces_limits(): void
    {
        $owner = User::create([
            'name' => 'Quota Owner',
            'email' => 'quota-owner@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        /** @var OrganizationLifecycleService $orgService */
        $orgService = $this->app->make(OrganizationLifecycleService::class);
        $org = $orgService->onboard($owner, 'Quota Org', 'quota-org');

        $plan = Plan::create(['code' => 'starter', 'name' => 'Starter', 'is_active' => true]);
        $v1 = PlanVersion::create(['plan_id' => $plan->id, 'version' => 1, 'price_minor' => 0, 'currency' => 'USD', 'trial_days' => 0]);
        PlanEntitlement::create(['plan_version_id' => $v1->id, 'capability' => 'limit.ai_tokens_monthly', 'type' => 'integer', 'value' => '100']);

        $this->app->make(SubscriptionLifecycleService::class)->subscribe($org->id, $v1, $owner->id, false);

        /** @var UsageMeteringService $usage */
        $usage = $this->app->make(UsageMeteringService::class);

        $first = $usage->consume($org->id, 'ai_tokens', 'limit.ai_tokens_monthly', 60, 'req-1');
        $this->assertSame(60, $first->used);

        // Same idempotency key does not double count
        $replay = $usage->consume($org->id, 'ai_tokens', 'limit.ai_tokens_monthly', 60, 'req-1');
        $this->assertSame(60, $replay->used);

        // Exceeding remaining 40 tokens throws
        $this->expectException(RuntimeException::class);
        $usage->consume($org->id, 'ai_tokens', 'limit.ai_tokens_monthly', 50, 'req-2');
    }

    public function test_non_platform_admin_cannot_set_entitlement_overrides(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => Hash::make('secret-pass-123'),
            'is_platform_admin' => false,
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/platform/organizations/1/entitlements/override', [
                'capability' => 'module.finance',
                'type' => 'boolean',
                'value' => 'true',
            ])
            ->assertStatus(403);
    }

    public function test_webhook_rejects_invalid_signature_and_deduplicates_valid_events(): void
    {
        $owner = User::create([
            'name' => 'Webhook Owner',
            'email' => 'webhook-owner@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $org = $this->app->make(OrganizationLifecycleService::class)->onboard($owner, 'Webhook Org', 'webhook-org');
        $plan = Plan::create(['code' => 'pro', 'name' => 'Pro', 'is_active' => true]);
        $v1 = PlanVersion::create(['plan_id' => $plan->id, 'version' => 1, 'price_minor' => 9900, 'currency' => 'USD', 'trial_days' => 14]);
        $sub = $this->app->make(SubscriptionLifecycleService::class)->subscribe($org->id, $v1, $owner->id, true);

        $provider = new HmacBillingProvider('test-webhook-secret');
        $this->app->instance(BillingProviderInterface::class, $provider);

        $payload = [
            'id' => 'evt_123',
            'type' => 'subscription.activated',
            'organization_id' => $org->id,
            'target_status' => 'active',
        ];
        $raw = json_encode($payload) ?: '';
        $sig = hash_hmac('sha256', $raw, 'test-webhook-secret');

        /** @var BillingWebhookService $webhookService */
        $webhookService = $this->app->make(BillingWebhookService::class);
        $first = $webhookService->handle($raw, $sig, $payload);
        $second = $webhookService->handle($raw, $sig, $payload);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(SubscriptionStatus::Active, $sub->fresh()?->status);

        $this->expectException(RuntimeException::class);
        $webhookService->handle($raw, 'bad-signature', $payload);
    }
}
