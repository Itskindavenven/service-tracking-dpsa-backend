<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed();
    }

    public function test_admin_can_create_user()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        $response = $this->postJson('/api/users', [
            'name' => 'Staff Baru',
            'email' => 'staff@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'Marketing'
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', ['email' => 'staff@example.com']);
    }

    public function test_admin_can_view_users()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        User::factory()->count(3)->create();

        $response = $this->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    }

    public function test_marketing_can_list_clients()
    {
        $marketing = User::factory()->create();
        $marketing->assignRole('Marketing');
        Sanctum::actingAs($marketing, ['*']);

        $response = $this->getJson('/api/clients');

        $response->assertStatus(200);
    }

    // Add MDL Item test if MDL flow is ready
    public function test_can_list_mdl_catalogs()
    {
        // Public or Protected? Let's assume protected for now or public for client
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $response = $this->getJson('/api/mdl'); // Assuming route exists from analysis

        $response->assertStatus(200);
    }
}
