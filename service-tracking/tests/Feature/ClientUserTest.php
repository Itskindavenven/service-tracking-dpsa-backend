<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RoleSeeder']);

        // Create admin user for authentication
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        $this->actingAs($admin, 'sanctum');
    }

    public function test_client_user_receives_correct_role()
    {
        // Create a client company
        $client = Client::create([
            'name' => 'Test Company',
            'email' => 'company@test.com',
        ]);

        // Create client user via API
        $response = $this->postJson('/api/client-users', [
            'client_id' => $client->id,
            'name' => 'Test Client User',
            'email' => 'clientuser@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'message' => 'Client user created successfully',
        ]);

        // Verify user was created
        $user = User::where('email', 'clientuser@test.com')->first();
        $this->assertNotNull($user);

        // Verify user has 'Client' role (capital C)
        $this->assertTrue($user->hasRole('Client'));

        // Verify user does NOT have 'client' role (lowercase)
        $this->assertFalse($user->hasRole('client'));

        // Verify user is linked to correct client
        $this->assertEquals($client->id, $user->client_id);
    }

    public function test_client_user_creation_fails_when_role_missing()
    {
        // Delete the Client role
        Role::where('name', 'Client')->delete();

        $client = Client::create([
            'name' => 'Test Company',
            'email' => 'company@test.com',
        ]);

        $response = $this->postJson('/api/client-users', [
            'client_id' => $client->id,
            'name' => 'Test Client User',
            'email' => 'clientuser@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'Role "Client" not found. Please create it first.'
        ]);
    }

    public function test_client_user_creation_validates_required_fields()
    {
        $response = $this->postJson('/api/client-users', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['client_id', 'name', 'email', 'password']);
    }

    public function test_client_user_creation_validates_unique_email()
    {
        // Create existing user
        User::factory()->create(['email' => 'existing@test.com']);

        $client = Client::create([
            'name' => 'Test Company',
            'email' => 'company@test.com',
        ]);

        $response = $this->postJson('/api/client-users', [
            'client_id' => $client->id,
            'name' => 'Test User',
            'email' => 'existing@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }
}
