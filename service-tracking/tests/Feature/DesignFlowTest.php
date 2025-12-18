<?php

namespace Tests\Feature;

use App\Models\Design;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DesignFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketing_can_upload_initial_design()
    {
        Storage::fake('s3');

        $marketing = User::factory()->create();
        $marketing->assignRole('Marketing');
        Sanctum::actingAs($marketing, ['*']);

        $studio = User::factory()->create();
        $studio->assignRole('Studio');

        $project = Project::factory()->create();

        $file = UploadedFile::fake()->image('sketch.jpg');

        $response = $this->postJson("/api/projects/{$project->id}/designs", [
            'studio_id' => $studio->id,
            'initial_file' => $file,
            'notes' => 'Tolong buatkan 3D realistik'
        ]);

        $response->assertStatus(202);
        // Status might be 'uploading' initially
        $this->assertDatabaseHas('designs', ['project_id' => $project->id, 'studio_id' => $studio->id]);
    }

    public function test_studio_can_view_tasks()
    {
        $studio = User::factory()->create();
        $studio->assignRole('Studio');
        Sanctum::actingAs($studio, ['*']);

        $project = Project::factory()->create();
        Design::create([
            'project_id' => $project->id,
            'studio_id' => $studio->id,
            'status' => 'pending_upload',
            'marketing_id' => 1 // dummy
        ]);

        $response = $this->getJson('/api/designs/my-tasks');

        $response->assertStatus(200)
            ->assertJsonFragment(['status' => 'pending_upload']);
    }

    public function test_studio_can_upload_final_design()
    {
        Storage::fake('s3');

        $studio = User::factory()->create();
        $studio->assignRole('Studio');
        Sanctum::actingAs($studio, ['*']);

        $project = Project::factory()->create();
        $design = Design::create([
            'project_id' => $project->id,
            'studio_id' => $studio->id,
            'status' => 'pending_upload',
            'marketing_id' => 1
        ]);

        $file = UploadedFile::fake()->image('render.jpg');

        $response = $this->postJson("/api/designs/{$design->id}/upload-final", [
            'final_file' => $file
        ]);

        $response->assertStatus(200);
        $this->assertEquals('pending_review', $design->fresh()->status);
    }

    public function test_marketing_can_approve_design()
    {
        $marketing = User::factory()->create();
        $marketing->assignRole('Marketing');
        Sanctum::actingAs($marketing, ['*']);

        $project = Project::factory()->create();
        $design = Design::create([
            'project_id' => $project->id,
            'studio_id' => 2,
            'status' => 'pending_review',
            'marketing_id' => $marketing->id
        ]);

        $response = $this->postJson("/api/designs/{$design->id}/approve");

        $response->assertStatus(200);
        $this->assertEquals('approved', $design->fresh()->status);
        $this->assertEquals('pending', $project->fresh()->status); // Project status updates to pending (ready)
    }
}
