<?php

namespace App\Kernel\ModuleRegistry\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleRegistryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_register_list_and_toggle_module(): void
    {
        $createResponse = $this->postJson('/api/v1/modules', [
            'name' => 'analytics',
            'version' => '1.0.0',
            'description' => 'Analytics module',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.name', 'analytics')
            ->assertJsonPath('data.status', 'enabled');

        $this->getJson('/api/v1/modules')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->patchJson('/api/v1/modules/analytics/status', ['enabled' => false])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'disabled');
    }
}
