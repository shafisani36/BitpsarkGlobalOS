<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Tests\Security;

use App\Kernel\Identity\Application\Services\OrganizationLifecycleService;
use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ModuleLifecycleSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unentitled_or_unprivileged_user_cannot_install_module(): void
    {
        ModuleRecord::create(['name' => 'crm', 'version' => '1.0.0', 'status' => 'enabled']);

        $owner = User::create([
            'name' => 'Owner',
            'email' => 'sec-mod-owner@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);
        $member = User::create([
            'name' => 'Member',
            'email' => 'sec-mod-member@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $org = $this->app->make(OrganizationLifecycleService::class)->onboard($owner, 'Sec Mod Co', 'sec-mod-co');
        OrganizationMembership::create([
            'organization_id' => $org->id,
            'user_id' => $member->id,
            'role' => 'member',
            'status' => MembershipStatus::Active,
        ]);

        // Unprivileged member gets 403
        $this->actingAs($member)
            ->withHeaders(['X-Organization-Id' => (string) $org->id])
            ->postJson('/api/v1/org/modules/crm/install')
            ->assertStatus(403);

        // Owner without entitlement gets 422
        $this->actingAs($owner)
            ->withHeaders(['X-Organization-Id' => (string) $org->id])
            ->postJson('/api/v1/org/modules/crm/install')
            ->assertStatus(422);
    }
}
