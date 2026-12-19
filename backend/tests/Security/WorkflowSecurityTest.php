<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Kernel\Identity\Application\Services\OrganizationLifecycleService;
use App\Kernel\Subscription\Application\Services\SubscriptionLifecycleService;
use App\Kernel\Subscription\Infrastructure\Models\Plan;
use App\Kernel\Subscription\Infrastructure\Models\PlanEntitlement;
use App\Kernel\Subscription\Infrastructure\Models\PlanVersion;
use App\Kernel\Tenancy\TenantContext;
use App\Kernel\Workflow\Application\Services\WorkflowEngine;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowDefinition;
use App\Models\User;
use App\Modules\CRM\Domain\Customer\Entities\Customer;
use App\Modules\CRM\Domain\Customer\ValueObjects\EmailAddress;
use App\Modules\CRM\Interfaces\Contracts\CustomerLookupContract;
use App\Modules\CRM\Interfaces\Contracts\CustomerRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkflowSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_tenant_workflow_and_customer_lookup_isolation(): void
    {
        $ownerA = User::create([
            'name' => 'Owner A',
            'email' => 'wf-owner-a@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);
        $ownerB = User::create([
            'name' => 'Owner B',
            'email' => 'wf-owner-b@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        /** @var OrganizationLifecycleService $orgService */
        $orgService = $this->app->make(OrganizationLifecycleService::class);
        $orgA = $orgService->onboard($ownerA, 'Org A', 'wf-org-a');
        $orgB = $orgService->onboard($ownerB, 'Org B', 'wf-org-b');

        $plan = Plan::create(['code' => 'wf-plan', 'name' => 'WF Plan', 'is_active' => true]);
        $pv = PlanVersion::create(['plan_id' => $plan->id, 'version' => 1, 'price_minor' => 0, 'currency' => 'USD', 'trial_days' => 0]);
        PlanEntitlement::create(['plan_version_id' => $pv->id, 'capability' => 'module.crm', 'type' => 'boolean', 'value' => 'true']);
        $this->app->make(SubscriptionLifecycleService::class)->subscribe($orgA->id, $pv, $ownerA->id, false);
        $this->app->make(SubscriptionLifecycleService::class)->subscribe($orgB->id, $pv, $ownerB->id, false);

        // Create a customer in Org A
        $this->app->make(TenantContext::class)->set($orgA);
        $customer = $this->app->make(CustomerRepositoryInterface::class)->save(new Customer(
            id: null,
            name: 'Secret Customer',
            email: new EmailAddress('secret@orga.test'),
        ));

        /** @var CustomerLookupContract $lookup */
        $lookup = $this->app->make(CustomerLookupContract::class);
        $this->assertNotNull($lookup->findForOrganization($orgA->id, (int) $customer->id));
        $this->assertNull($lookup->findForOrganization($orgB->id, (int) $customer->id));

        // Workflow in Org A cannot be read by Org B
        WorkflowDefinition::create([
            'key' => 'simple.wf',
            'version' => 1,
            'name' => 'Simple',
            'is_active' => true,
            'steps' => [],
        ]);
        $instance = $this->app->make(WorkflowEngine::class)->start($orgA->id, 'simple.wf', $ownerA->id);

        $this->actingAs($ownerB)
            ->withHeaders(['X-Organization-Id' => (string) $orgB->id])
            ->getJson("/api/v1/workflows/{$instance->id}")
            ->assertStatus(404);
    }
}
