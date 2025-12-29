<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        Role::create(['name' => 'Super-Admin']);
        Role::create(['name' => 'Marketing']);
        Role::create(['name' => 'Studio']);
        Role::create(['name' => 'Gudang']);
        Role::create(['name' => 'Produksi']);
        Role::create(['name' => 'Keuangan']);
        Role::create(['name' => 'Quality Control']);
        Role::create(['name' => 'PPIC']);
        Role::create(['name' => 'Client']);
    }

    // ========================================
    // SELF-REGISTRATION TESTS (INTERNAL STAFF)
    // ========================================

    public function test_internal_staff_can_self_register()
    {
        $response = $this->postJson('/api/internal/register', [
            'name' => 'John Marketing',
            'email' => 'john.marketing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Marketing',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'access_token',
                    'token_type',
                    'user' => ['id', 'name', 'email', 'role'],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john.marketing@example.com',
        ]);

        $user = User::where('email', 'john.marketing@example.com')->first();
        $this->assertTrue($user->hasRole('Marketing'));
    }

    public function test_internal_register_requires_valid_role()
    {
        $response = $this->postJson('/api/internal/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'InvalidRole',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_internal_register_rejects_super_admin_role()
    {
        $response = $this->postJson('/api/internal/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Super-Admin',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_internal_register_rejects_client_role()
    {
        $response = $this->postJson('/api/internal/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Client',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_internal_register_assigns_role_automatically()
    {
        $this->postJson('/api/internal/register', [
            'name' => 'Studio User',
            'email' => 'studio@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Studio',
        ]);

        $user = User::where('email', 'studio@example.com')->first();
        $this->assertTrue($user->hasRole('Studio'));
        $this->assertCount(1, $user->getRoleNames());
    }

    public function test_internal_register_returns_access_token()
    {
        $response = $this->postJson('/api/internal/register', [
            'name' => 'PPIC User',
            'email' => 'ppic@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'PPIC',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['access_token']]);
    }

    // ========================================
    // SELF-REGISTRATION TESTS (EXTERNAL CLIENTS)
    // ========================================

    public function test_client_can_self_register()
    {
        $client = Client::create([
            'name' => 'John Doe',
            'company_name' => 'PT ABC',
            'email' => 'john@ptabc.com',
        ]);

        $response = $this->postJson('/api/external/register', [
            'name' => 'Jane Client',
            'email' => 'jane@clientcompany.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'client_id' => $client->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'access_token',
                    'token_type',
                    'user' => ['id', 'name', 'email', 'role', 'client_id'],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@clientcompany.com',
            'client_id' => $client->id,
        ]);
    }

    public function test_external_register_requires_valid_client_id()
    {
        $response = $this->postJson('/api/external/register', [
            'name' => 'Test Client',
            'email' => 'test@client.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'client_id' => 999,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['client_id']);
    }

    public function test_external_register_auto_assigns_client_role()
    {
        $client = Client::create([
            'name' => 'Test Company',
            'company_name' => 'PT Test',
            'email' => 'test@pttest.com',
        ]);

        $this->postJson('/api/external/register', [
            'name' => 'Client User',
            'email' => 'user@pttest.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'client_id' => $client->id,
        ]);

        $user = User::where('email', 'user@pttest.com')->first();
        $this->assertTrue($user->hasRole('Client'));
    }

    public function test_external_register_links_to_client_company()
    {
        $client = Client::create([
            'name' => 'Company Owner',
            'company_name' => 'PT XYZ',
            'email' => 'owner@ptxyz.com',
        ]);

        $this->postJson('/api/external/register', [
            'name' => 'Employee User',
            'email' => 'employee@ptxyz.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'client_id' => $client->id,
        ]);

        $user = User::where('email', 'employee@ptxyz.com')->first();
        $this->assertEquals($client->id, $user->client_id);
    }

    public function test_external_register_returns_access_token()
    {
        $client = Client::create([
            'name' => 'Test',
            'company_name' => 'PT Test',
            'email' => 'test@test.com',
        ]);

        $response = $this->postJson('/api/external/register', [
            'name' => 'User',
            'email' => 'user@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'client_id' => $client->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['access_token']]);
    }

    public function test_multiple_users_can_register_for_same_client_company()
    {
        $client = Client::create([
            'name' => 'Company Admin',
            'company_name' => 'PT ABC',
            'email' => 'admin@ptabc.com',
        ]);

        // First user
        $response1 = $this->postJson('/api/external/register', [
            'name' => 'John Doe',
            'email' => 'john@ptabc.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'client_id' => $client->id,
        ]);

        // Second user
        $response2 = $this->postJson('/api/external/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@ptabc.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'client_id' => $client->id,
        ]);

        $response1->assertStatus(201);
        $response2->assertStatus(201);

        $user1 = User::where('email', 'john@ptabc.com')->first();
        $user2 = User::where('email', 'jane@ptabc.com')->first();

        $this->assertEquals($client->id, $user1->client_id);
        $this->assertEquals($client->id, $user2->client_id);
        $this->assertTrue($user1->hasRole('Client'));
        $this->assertTrue($user2->hasRole('Client'));
    }

    // ========================================
    // ADMIN CRUD AUTHORIZATION TESTS
    // ========================================

    public function test_super_admin_can_create_internal_user()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        $response = $this->postJson('/api/users', [
            'name' => 'New Marketing User',
            'email' => 'newmarketing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Marketing',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', ['email' => 'newmarketing@example.com']);
    }

    public function test_non_admin_cannot_create_user()
    {
        $marketing = User::factory()->create();
        $marketing->assignRole('Marketing');
        Sanctum::actingAs($marketing, ['*']);

        $response = $this->postJson('/api/users', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Studio',
        ]);

        $response->assertStatus(403);
    }

    public function test_client_cannot_access_user_endpoints()
    {
        $client = Client::create([
            'name' => 'Client',
            'company_name' => 'PT Client',
            'email' => 'client@client.com',
        ]);

        $clientUser = User::factory()->create(['client_id' => $client->id]);
        $clientUser->assignRole('Client');
        Sanctum::actingAs($clientUser, ['*']);

        $response = $this->postJson('/api/users', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Marketing',
        ]);

        $response->assertStatus(403);
    }

    // ========================================
    // ADMIN CRUD OPERATION TESTS
    // ========================================

    public function test_can_list_all_users()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        User::factory()->count(5)->create()->each(function ($user) {
            $user->assignRole('Marketing');
        });

        $response = $this->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'role']]]);
    }

    public function test_can_filter_users_by_role()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        User::factory()->count(3)->create()->each(fn($u) => $u->assignRole('Studio'));
        User::factory()->count(2)->create()->each(fn($u) => $u->assignRole('Marketing'));

        $response = $this->getJson('/api/users?role=Studio');

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
    }

    public function test_can_view_single_user()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        $user = User::factory()->create();
        $user->assignRole('PPIC');

        $response = $this->getJson("/api/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'PPIC');
    }

    public function test_can_update_user_information()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        $user = User::factory()->create();
        $user->assignRole('Marketing');

        $response = $this->patchJson("/api/users/{$user->id}", [
            'name' => 'Updated Name',
            'role' => 'Studio',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
        ]);

        $user->refresh();
        $this->assertTrue($user->hasRole('Studio'));
    }

    public function test_can_delete_user()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        $user = User::factory()->create();
        $user->assignRole('Gudang');

        $response = $this->deleteJson("/api/users/{$user->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    // ========================================
    // VALIDATION TESTS
    // ========================================

    public function test_email_must_be_unique_across_all_registrations()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->postJson('/api/internal/register', [
            'name' => 'Test',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Marketing',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_password_must_be_confirmed()
    {
        $response = $this->postJson('/api/internal/register', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different',
            'role' => 'Marketing',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_password_minimum_8_characters()
    {
        $response = $this->postJson('/api/internal/register', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
            'role' => 'Marketing',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_cannot_create_user_with_invalid_role()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        $response = $this->postJson('/api/users', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'InvalidRole',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    // ========================================
    // BUSINESS LOGIC TESTS
    // ========================================

    public function test_cannot_delete_super_admin_user()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        $anotherAdmin = User::factory()->create();
        $anotherAdmin->assignRole('Super-Admin');

        $response = $this->deleteJson("/api/users/{$anotherAdmin->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('users', ['id' => $anotherAdmin->id]);
    }

    public function test_cannot_delete_self()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super-Admin');
        Sanctum::actingAs($admin, ['*']);

        $response = $this->deleteJson("/api/users/{$admin->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_role_is_automatically_assigned_on_creation()
    {
        $this->postJson('/api/internal/register', [
            'name' => 'Auto Role User',
            'email' => 'autorole@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Keuangan',
        ]);

        $user = User::where('email', 'autorole@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('Keuangan'));
    }

    public function test_user_can_only_have_one_role()
    {
        $this->postJson('/api/internal/register', [
            'name' => 'Single Role User',
            'email' => 'singlerole@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Quality Control',
        ]);

        $user = User::where('email', 'singlerole@example.com')->first();
        $this->assertCount(1, $user->getRoleNames());
        $this->assertTrue($user->hasRole('Quality Control'));
    }
}
