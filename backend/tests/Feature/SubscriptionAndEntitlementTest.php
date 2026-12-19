<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Kernel\Identity\Application\Services\OrganizationLifecycleService;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;
use App\Kernel\Subscription\Application\Services\SubscriptionLifecycleService;
use App\Kernel\Subscription\Domain\Enums\SubscriptionStatus;
use App\Kernel\Subscription\Infrastructure\Models\Plan;
use App\Kernel\Subscription\Infrastructure\Models\PlanEntitlement;
use App\Kernel\Subscription\Infrastructure\Models\PlanVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SubscriptionAndEntitlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_versioning_entitlements_and_module_enforcement(): void
    {
        ModuleRecord::create(['name' => 'crm', 'version' => '1.0.0', 'status' => 'enabled']);
        ModuleRecord::create(['name' => 'finance', 'version' => '1.0.0', 'status' => 'enabled']);

        $owner = User::create([
            'name' => 'Sub Owner',
            'email' => 'sub-owner@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        /** @var OrganizationLifecycleService $orgService */
        $orgService = $this->app->make(OrganizationLifecycleService::class);
        $org = $orgService->onboard($owner, 'Billing Co', 'billing-co');

        $plan = Plan::create(['code' => 'business', 'name' => 'Business', 'is_active' => true]);
        $v1 = PlanVersion::create([
            'plan_id' => $plan->id,
            'version' => 1,
            'billing_interval' => 'monthly',
            'price_minor' => 4900,
            'currency' => 'USD',
            'trial_days' => 14,
            'is_published' => true,
        ]);

        PlanEntitlement::create(['plan_version_id' => $v1->id, 'capability' => 'module.crm', 'type' => 'boolean', 'value' => 'true']);
        PlanEntitlement::create(['plan_version_id' => $v1->id, 'capability' => 'module.finance', 'type' => 'boolean', 'value' => 'false']);
        PlanEntitlement::create(['plan_version_id' => $v1->id, 'capability' => 'limit.ai_tokens_monthly', 'type' => 'integer', 'value' => '5000']);

        /** @var SubscriptionLifecycleService $subService */
        $subService = $this->app->make(SubscriptionLifecycleService::class);
        $subscription = $subService->subscribe($org->id, $v1, $owner->id);

        /** @var EntitlementService $entitlements */
        $entitlements = $this->app->make(EntitlementService::class);
        $this->assertTrue($entitlements->hasModule($org->id, 'crm'));
        $this->assertFalse($entitlements->hasModule($org->id, 'finance'));
        $this->assertSame(5000, $entitlements->getLimit($org->id, 'limit.ai_tokens_monthly'));

        // Entitled CRM route succeeds; unentitled Finance route is blocked with 403
        $headers = ['X-Organization-Id' => (string) $org->id];
        $this->actingAs($owner)->withHeaders($headers)->getJson('/api/v1/crm/customers')->assertStatus(200);
        $this->actingAs($owner)->withHeaders($headers)->getJson('/api/v1/finance/invoices')->assertStatus(403);

        // Activate trial, then suspend subscription -> immediately revokes module entitlements
        $subService->transitionStatus($subscription, SubscriptionStatus::Active, $owner->id, 'Converted');
        $subService->transitionStatus($subscription, SubscriptionStatus::Suspended, $owner->id, 'Payment failed');
        $this->assertFalse($entitlements->hasModule($org->id, 'crm'));
        $this->actingAs($owner)->withHeaders($headers)->getJson('/api/v1/crm/customers')->assertStatus(403);
    }
}
