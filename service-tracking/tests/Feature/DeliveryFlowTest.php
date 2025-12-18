<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliveryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_qc_can_pass_project()
    {
        $qc = User::factory()->create();
        $qc->assignRole('QC'); // Or Quality Control
        Sanctum::actingAs($qc, ['*']);

        $project = Project::factory()->create(['status' => 'in_progress']);

        $response = $this->postJson("/api/projects/{$project->id}/pass-qc");

        $response->assertStatus(200)
            ->assertJsonFragment(['status' => 'delivery']);
    }

    public function test_logistics_can_upload_surat_jalan()
    {
        Storage::fake('s3');

        $logistics = User::factory()->create();
        $logistics->assignRole('PPIC'); // Assuming PPIC/Logistics handles this
        Sanctum::actingAs($logistics, ['*']);

        $project = Project::factory()->create(['status' => 'delivery']);

        // Buat dummy delivery jika perlu, atau endpoint otomatis buat
        // Untuk case ini kita tes endpoint project delivery
        $file = UploadedFile::fake()->create('surat_jalan.pdf');

        $response = $this->postJson("/api/projects/{$project->id}/deliveries", [
            'type' => 'surat_jalan',
            'file' => $file,
            'description' => 'Pengiriman Tahap 1'
        ]);

        $response->assertStatus(200);
        // Assert storage has file logic
    }

    public function test_logistics_can_upload_bast()
    {
        Storage::fake('s3');

        $logistics = User::factory()->create();
        $logistics->assignRole('PPIC');
        Sanctum::actingAs($logistics, ['*']);

        $project = Project::factory()->create(['status' => 'delivery']);
        $file = UploadedFile::fake()->create('bast.pdf');

        $response = $this->postJson("/api/projects/{$project->id}/basts", [
            'file' => $file,
            'notes' => 'Serah terima selesai'
        ]);

        $response->assertStatus(201); // or 200 depending on controller
        $this->assertDatabaseHas('basts', ['project_id' => $project->id]);
    }
}
