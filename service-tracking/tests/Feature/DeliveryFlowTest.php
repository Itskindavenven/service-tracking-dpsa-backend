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

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_qc_can_pass_project()
    {
        $qc = User::factory()->create();
        $qc->assignRole('Quality Control'); // Or Quality Control
        Sanctum::actingAs($qc, ['*']);

        $project = Project::factory()->create(['status' => 'in_progress']);

        $response = $this->postJson("/api/projects/{$project->id}/pass-qc");

        $response->assertStatus(200)
            ->assertJsonFragment(['status' => 'delivery']);
    }

    public function test_logistics_can_upload_surat_jalan()
    {
        Storage::fake('public');

        $logistics = User::factory()->create();
        $logistics->assignRole('PPIC');
        Sanctum::actingAs($logistics, ['*']);

        $project = Project::factory()->create(['status' => 'delivery']);

        // 1. Sync / Create Delivery Slot
        $this->postJson("/api/projects/{$project->id}/deliveries", [
            'jumlah_delivery' => 1,
            'items' => [
                ['delivery_order' => 1, 'plat_truck' => 'B 1234 XYZ']
            ]
        ])->assertStatus(200);

        $delivery = \App\Models\ProjectDelivery::where('project_id', $project->id)->first();

        // 2. Upload Surat Jalan
        $file = UploadedFile::fake()->create('surat_jalan.pdf');

        $response = $this->postJson("/api/deliveries/{$delivery->id}/surat-jalan", [
            'file' => $file
        ]);

        $response->assertStatus(200);
        
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        $disk->assertExists($delivery->fresh()->surat_jalan_path);
    }

    public function test_logistics_can_upload_bast()
    {
        Storage::fake('public');

        $logistics = User::factory()->create();
        $logistics->assignRole('PPIC');
        Sanctum::actingAs($logistics, ['*']);

        $project = Project::factory()->create(['status' => 'delivery']);
        $file = UploadedFile::fake()->create('bast.pdf');

        $response = $this->postJson("/api/projects/{$project->id}/basts", [
            'file' => $file,
            'no_surat' => 'BAST/001/TEST',
            'date' => '2024-01-01',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('basts', ['project_id' => $project->id]);
    }
}
