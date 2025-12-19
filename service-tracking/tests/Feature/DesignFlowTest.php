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

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_marketing_can_upload_initial_design()
    {
        Storage::fake('public');

        $marketing = User::factory()->create();
        $marketing->assignRole('Marketing');
        Sanctum::actingAs($marketing, ['*']);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('sketch.jpg');

        $response = $this->postJson("/api/projects/{$project->id}/designs", [
            'title' => 'Initial Sketch',
            'type' => 'initial',
            'file' => $file,
        ]);

        $response->assertStatus(202);

        // Check database for design creation
        // Note: Status is 'uploading' initially, and job processes it.
        $this->assertDatabaseHas('designs', [
            'project_id' => $project->id,
            'title' => 'Initial Sketch',
            'status' => 'uploading'
        ]);
    }

    public function test_studio_can_view_tasks()
    {
        $studio = User::factory()->create();
        $studio->assignRole('Studio');
        Sanctum::actingAs($studio, ['*']);

        $project = Project::factory()->create();
        Design::create([
            'project_id' => $project->id,
            'user_id' => $studio->id, // Assigned to studio
            'studio_id' => $studio->id,
            'title' => 'Task 1',
            'file_path' => 'dummy/path.jpg',
            'status' => 'pending_upload',
            'type' => 'initial'
        ]);

        $response = $this->getJson('/api/designs/my-tasks');

        $response->assertStatus(200)
            ->assertJsonFragment(['status' => 'pending_upload']);
    }

    public function test_studio_can_upload_final_design()
    {
        Storage::fake('public');

        $studio = User::factory()->create();
        $studio->assignRole('Studio');
        Sanctum::actingAs($studio, ['*']);

        $project = Project::factory()->create();
        $design = Design::create([
            'project_id' => $project->id,
            'user_id' => $studio->id,
            'studio_id' => $studio->id,
            'title' => 'Task 1',
            'file_path' => 'dummy/path.jpg',
            'status' => 'pending_upload',
            'type' => 'initial'
        ]);

        $file = UploadedFile::fake()->create('render.jpg');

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

        $project = Project::factory()->create(['status' => 'designing']);
        $studio = User::factory()->create();

        $design = Design::create([
            'project_id' => $project->id,
            'user_id' => $studio->id,
            'studio_id' => $studio->id,
            'title' => 'Final Render',
            'file_path' => 'designs/final.jpg',
            'status' => 'pending_review',
            'type' => 'final'
        ]);

        $response = $this->postJson("/api/designs/{$design->id}/approve");

        $response->assertStatus(200);
        $this->assertEquals('approved', $design->fresh()->status);
        $this->assertEquals('pending', $project->fresh()->status);
    }
}
