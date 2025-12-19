<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinanceFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed();
    }

    public function test_finance_can_create_invoice()
    {
        $finance = User::factory()->create();
        $role = \Spatie\Permission\Models\Role::where('name', 'Keuangan')->firstOrFail();
        $finance->assignRole($role);
        Sanctum::actingAs($finance, ['*']);

        $project = Project::factory()->create();

        $response = $this->postJson("/api/invoices", [
            'project_id' => $project->id,
            'amount' => 5000000,
            'termin' => 'DP 30%',
            'due_date' => now()->addDays(7)->format('Y-m-d'),
        ]);

        if ($response->status() !== 201) {
            // dump($response->status());
            // dump($response->getContent());
        }

        $response->assertStatus(201);
        $this->assertDatabaseHas('invoices', [
            'project_id' => $project->id,
            'amount' => 5000000
        ]);
    }

    public function test_client_can_upload_payment_proof()
    {
        Storage::fake('public'); // or public disk

        $clientUser = User::factory()->create();
        // Assume client user role or ownership check logic
        $role = \Spatie\Permission\Models\Role::where('name', 'Client')->firstOrFail();
        $clientUser->assignRole($role);
        Sanctum::actingAs($clientUser, ['*']);

        $invoice = Invoice::factory()->create(['status' => 'unpaid']);
        $file = UploadedFile::fake()->create('struk.jpg', 100); // 100KB

        $response = $this->postJson("/api/invoices/{$invoice->id}/upload-proof", [
            'proof' => $file
        ]);

        if ($response->status() !== 200) {
            dump($response->status());
            dump($response->getContent());
        }

        $response->assertStatus(200);
        $this->assertEquals('waiting_verification', $invoice->fresh()->status);
    }

    public function test_finance_can_verify_payment()
    {
        $finance = User::factory()->create();
        $role = \Spatie\Permission\Models\Role::where('name', 'Keuangan')->firstOrFail();
        $finance->assignRole($role);
        Sanctum::actingAs($finance, ['*']);

        $invoice = Invoice::factory()->create(['status' => 'paid_waiting_verification']);

        $response = $this->postJson("/api/invoices/{$invoice->id}/verify");

        if ($response->status() !== 200) {
            dump($response->status());
            dump($response->getContent());
        }

        $response->assertStatus(200);
        $this->assertEquals('paid', $invoice->fresh()->status);
    }
}
