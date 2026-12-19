<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_and_create_projects(): void
    {
        $createResponse = $this->postJson('/api/v1/projects', [
            'name' => 'Alpha Service',
            'description' => 'First test project',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.name', 'Alpha Service')
            ->assertJsonPath('data.slug', 'alpha-service');

        $this->assertDatabaseHas('projects', ['slug' => 'alpha-service']);

        $listResponse = $this->getJson('/api/v1/projects');
        $listResponse->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $project = Project::firstOrFail();
        $this->deleteJson("/api/v1/projects/{$project->id}")
            ->assertStatus(204);
    }
}
