<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Authorization\Domain\Enums\DataScope;
use App\Kernel\Identity\Application\Services\OrganizationLifecycleService;
use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_enforces_rbac_data_scope_cache_invalidation_and_cross_org_isolation(): void
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'rbac-owner@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);
        $sales = User::create([
            'name' => 'Sales',
            'email' => 'rbac-sales@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        /** @var OrganizationLifecycleService $lifecycle */
        $lifecycle = $this->app->make(OrganizationLifecycleService::class);
        $orgA = $lifecycle->onboard($owner, 'Org Alpha', 'org-alpha');
        $orgB = $lifecycle->onboard($owner, 'Org Beta', 'org-beta');

        OrganizationMembership::create([
            'organization_id' => $orgA->id,
            'user_id' => $sales->id,
            'role' => 'member',
            'status' => MembershipStatus::Active,
        ]);

        /** @var RbacService $rbac */
        $rbac = $this->app->make(RbacService::class);
        $salesRole = $rbac->createRole($orgA->id, $owner->id, 'Sales Executive', [
            'crm.customers.view',
            'crm.customers.create',
        ]);

        $rbac->assignRole($orgA->id, $owner->id, $sales->id, $salesRole->id, DataScope::Assigned);

        // Allowed within assigned scope in Org A
        $this->assertTrue($rbac->allows($sales->id, $orgA->id, 'crm.customers.view', DataScope::Assigned));
        // Denied for organization-wide scope
        $this->assertFalse($rbac->allows($sales->id, $orgA->id, 'crm.customers.view', DataScope::Organization));
        // Denied for unassigned permission
        $this->assertFalse($rbac->allows($sales->id, $orgA->id, 'finance.invoices.approve'));
        // Denied in Org B (cross-tenant isolation)
        $this->assertFalse($rbac->allows($sales->id, $orgB->id, 'crm.customers.view'));

        // Revocation immediately invalidates cached permission
        $rbac->revokeRole($orgA->id, $owner->id, $sales->id, $salesRole->id);
        $this->assertFalse($rbac->allows($sales->id, $orgA->id, 'crm.customers.view'));
    }

    public function test_unprivileged_user_cannot_create_roles_via_api(): void
    {
        $owner = User::create([
            'name' => 'Owner 2',
            'email' => 'rbac-owner2@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);
        $member = User::create([
            'name' => 'Member',
            'email' => 'rbac-member@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        /** @var OrganizationLifecycleService $lifecycle */
        $lifecycle = $this->app->make(OrganizationLifecycleService::class);
        $org = $lifecycle->onboard($owner, 'Org Gamma', 'org-gamma');

        OrganizationMembership::create([
            'organization_id' => $org->id,
            'user_id' => $member->id,
            'role' => 'member',
            'status' => MembershipStatus::Active,
        ]);

        $this->actingAs($member)
            ->withHeaders(['X-Organization-Id' => (string) $org->id])
            ->postJson('/api/v1/rbac/roles', ['name' => 'SuperRole'])
            ->assertStatus(403);

        // Unprivileged member cannot create projects without projects.create permission
        $this->actingAs($member)
            ->withHeaders(['X-Organization-Id' => (string) $org->id])
            ->postJson('/api/v1/projects', ['name' => 'Unauthorized Project'])
            ->assertStatus(403);
    }
}
