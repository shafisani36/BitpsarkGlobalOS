<?php

namespace App\Modules\CRM\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_and_list_customers(): void
    {
        $response = $this->postJson('/api/v1/crm/customers', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'company' => 'Acme Inc',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.email', 'jane@example.com');

        $this->getJson('/api/v1/crm/customers')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}
