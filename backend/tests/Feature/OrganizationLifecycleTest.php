<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Kernel\Identity\Application\Services\OrganizationLifecycleService;
use App\Kernel\Identity\Domain\Enums\OrganizationStatus;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class OrganizationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboards_organization_with_settings_and_owner_role(): void
    {
        $owner = User::create([
            'name' => 'Founder',
            'email' => 'founder@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        /** @var OrganizationLifecycleService $service */
        $service = $this->app->make(OrganizationLifecycleService::class);
        $org = $service->onboard($owner, 'ABC Technologies', 'abc-tech', [
            'timezone' => 'Asia/Karachi',
            'currency' => 'PKR',
        ]);

        $this->assertSame(OrganizationStatus::Active, $org->status);
        $this->assertSame('Asia/Karachi', $org->settings?->timezone);
        $this->assertSame('PKR', $org->settings?->currency);
        $this->assertDatabaseHas('roles', ['organization_id' => $org->id, 'slug' => 'owner']);
    }

    public function test_enforces_valid_status_transitions_and_invitation_expiration(): void
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);
        $invitee = User::create([
            'name' => 'Invitee',
            'email' => 'invitee@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        /** @var OrganizationLifecycleService $service */
        $service = $this->app->make(OrganizationLifecycleService::class);
        $org = $service->onboard($owner, 'Test Org', 'test-org');

        $service->transitionStatus($org, OrganizationStatus::Suspended, $owner->id);
        $this->assertSame(OrganizationStatus::Suspended, $org->fresh()?->status);

        // Switching to a suspended organization must fail with 403
        $this->actingAs($owner)
            ->postJson('/api/v1/organizations/switch', ['organization_id' => $org->id])
            ->assertStatus(403);

        // Deleted -> Active transition must fail
        $service->transitionStatus($org, OrganizationStatus::DeletionPending, $owner->id);
        $service->transitionStatus($org, OrganizationStatus::Deleted, $owner->id);

        $this->expectException(InvalidArgumentException::class);
        $service->transitionStatus($org->fresh() ?? Organization::findOrFail($org->id), OrganizationStatus::Active, $owner->id);
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        $owner = User::create([
            'name' => 'Owner 2',
            'email' => 'owner2@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);
        $invitee = User::create([
            'name' => 'Invitee 2',
            'email' => 'invitee2@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        /** @var OrganizationLifecycleService $service */
        $service = $this->app->make(OrganizationLifecycleService::class);
        $org = $service->onboard($owner, 'Invite Org', 'invite-org');

        $invited = $service->invite($org, $owner->id, 'invitee2@example.com', 'member', -1);

        $this->expectException(RuntimeException::class);
        $service->acceptInvitation($invited['plain_token'], $invitee);
    }
}
