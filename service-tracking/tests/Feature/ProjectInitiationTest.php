<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectInitiationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed();
    }

    public function test_marketing_can_login()
    {
        $email = fake()->unique()->safeEmail();
        $user = User::factory()->create([
            'email' => $email,
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('Marketing');

        $response = $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['access_token']);
    }

    public function test_marketing_can_create_client()
    {
        $user = User::factory()->create();
        $user->assignRole('Marketing');
        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/clients', [
            'name' => 'Mall Hartono',
            'company_name' => 'PT Hartono Jaya',
            'email' => 'hartono.jaya@example.com',
            'phone_number' => '081211112222',
            'address' => 'Jl. Hartono No. 1'
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['name' => 'Mall Hartono']);

        $this->assertDatabaseHas('clients', ['email' => 'hartono.jaya@example.com']);
    }

    public function test_marketing_can_create_project()
    {
        $user = User::factory()->create();
        $user->assignRole('Marketing');
        Sanctum::actingAs($user, ['*']);

        $client = Client::factory()->create();

        $response = $this->postJson('/api/projects', [
            'name' => 'Interior Ruang Tamu Modern',
            'client_id' => $client->id,
            'description' => 'Pembuatan backdrop TV',
            'due_date' => '2025-12-20',
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['name' => 'Interior Ruang Tamu Modern']);

        $this->assertDatabaseHas('projects', ['name' => 'Interior Ruang Tamu Modern']);
    }

    public function test_marketing_can_add_items_to_project()
    {
        $user = User::factory()->create();
        $user->assignRole('Marketing');
        Sanctum::actingAs($user, ['*']);

        $project = Project::factory()->create();

        $response = $this->postJson("/api/projects/{$project->id}/items", [
            'name' => 'Backdrop TV HPL',
            'description' => 'Ukuran 2x3 meter',
            'quantity' => 1
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('project_items', [
            'project_id' => $project->id,
            'item' => 'Backdrop TV HPL'
        ]);
    }
}
