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

    public function test_finance_can_create_invoice()
    {
        $finance = User::factory()->create();
        $finance->assignRole('Keuangan');
        Sanctum::actingAs($finance, ['*']);

        $project = Project::factory()->create();

        $response = $this->postJson("/api/invoices", [
            'project_id' => $project->id,
            'amount' => 5000000,
            'description' => 'DP 30%',
            'type' => 'DP'
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('invoices', [
            'project_id' => $project->id,
            'amount' => 5000000
        ]);
    }

    public function test_client_can_upload_payment_proof()
    {
        Storage::fake('s3'); // or public disk

        $clientUser = User::factory()->create();
        // Assume client user role or ownership check logic
        $clientUser->assignRole('Client');
        Sanctum::actingAs($clientUser, ['*']);

        $invoice = Invoice::factory()->create(['status' => 'unpaid']);
        $file = UploadedFile::fake()->image('struk.jpg');

        $response = $this->postJson("/api/invoices/{$invoice->id}/upload-proof", [
            'proof_file' => $file
        ]);

        $response->assertStatus(200);
        $this->assertEquals('paid_waiting_verification', $invoice->fresh()->status);
    }

    public function test_finance_can_verify_payment()
    {
        $finance = User::factory()->create();
        $finance->assignRole('Keuangan');
        Sanctum::actingAs($finance, ['*']);

        $invoice = Invoice::factory()->create(['status' => 'paid_waiting_verification']);

        $response = $this->postJson("/api/invoices/{$invoice->id}/verify");

        $response->assertStatus(200);
        $this->assertEquals('paid', $invoice->fresh()->status);
    }
}
