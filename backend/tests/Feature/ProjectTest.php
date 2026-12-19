<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_and_create_projects(): void
    {
        $user = User::create([
            'name' => 'Project Owner',
            'email' => 'project-owner@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $org = Organization::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Acme Org',
            'slug' => 'acme-org',
            'status' => 'active',
            'owner_user_id' => $user->id,
        ]);

        OrganizationMembership::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'status' => MembershipStatus::Active,
        ]);

        $headers = ['X-Organization-Id' => (string) $org->id];

        $createResponse = $this->actingAs($user)
            ->withHeaders($headers)
            ->postJson('/api/v1/projects', [
                'name' => 'Alpha Service',
                'description' => 'First test project',
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.name', 'Alpha Service')
            ->assertJsonPath('data.slug', 'alpha-service');

        $this->assertDatabaseHas('projects', [
            'tenant_id' => $org->id,
            'slug' => 'alpha-service',
        ]);

        $this->actingAs($user)
            ->withHeaders($headers)
            ->getJson('/api/v1/projects')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $project = Project::firstOrFail();
        $this->actingAs($user)
            ->withHeaders($headers)
            ->deleteJson("/api/v1/projects/{$project->id}")
            ->assertStatus(204);
    }
}
