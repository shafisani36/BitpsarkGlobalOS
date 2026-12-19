<?php

declare(strict_types=1);

namespace App\Modules\CRM\Tests\Feature;

use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_and_list_customers(): void
    {
        ModuleRecord::create([
            'name' => 'crm',
            'version' => '1.0.0',
            'status' => 'enabled',
        ]);

        $user = User::create([
            'name' => 'CRM User',
            'email' => 'crm-user@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $org = Organization::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'CRM Org',
            'slug' => 'crm-org',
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

        $response = $this->actingAs($user)
            ->withHeaders($headers)
            ->postJson('/api/v1/crm/customers', [
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'company' => 'Acme Inc',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.email', 'jane@example.com');

        $this->actingAs($user)
            ->withHeaders($headers)
            ->getJson('/api/v1/crm/customers')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}
