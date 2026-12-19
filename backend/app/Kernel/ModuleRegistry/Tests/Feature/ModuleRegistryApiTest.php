<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ModuleRegistryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_register_list_and_toggle_module(): void
    {
        $admin = User::create([
            'name' => 'Platform Admin',
            'email' => 'platform-admin@example.com',
            'password' => Hash::make('secret-pass-123'),
            'is_platform_admin' => true,
        ]);

        $createResponse = $this->actingAs($admin)->postJson('/api/v1/modules', [
            'name' => 'analytics',
            'version' => '1.0.0',
            'description' => 'Analytics module',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.name', 'analytics')
            ->assertJsonPath('data.status', 'enabled');

        $this->actingAs($admin)->getJson('/api/v1/modules')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin)->patchJson('/api/v1/modules/analytics/status', ['enabled' => false])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'disabled');
    }
}
