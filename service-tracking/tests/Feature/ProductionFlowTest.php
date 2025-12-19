<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed();
    }

    public function test_ppic_can_assign_division()
    {
        $ppic = User::factory()->create();
        $ppic->assignRole('PPIC');
        Sanctum::actingAs($ppic, ['*']);

        $project = Project::factory()->create(['status' => 'pending']);
        $item = ProjectItem::factory()->create(['project_id' => $project->id]);

        $response = $this->postJson("/api/ppic/item/{$item->id}/assign", [
            'divisi' => 'DPSA Pusat'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('DPSA Pusat', $item->fresh()->divisi);
    }

    public function test_warehouse_can_update_material_status()
    {
        $gudang = User::factory()->create();
        $gudang->assignRole('Gudang');
        Sanctum::actingAs($gudang, ['*']);

        $project = Project::factory()->create();
        $item = ProjectItem::factory()->create([
            'project_id' => $project->id,
            'material_status' => 'Not Available'
        ]);

        $response = $this->postJson("/api/warehouse/item/{$item->id}/material-status", [
            'status' => 'Selesai'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Selesai', $item->fresh()->material_status);
    }

    public function test_production_can_update_progress()
    {
        $produksi = User::factory()->create();
        $produksi->assignRole('Produksi');
        Sanctum::actingAs($produksi, ['*']);

        $project = Project::factory()->create();
        $item = ProjectItem::factory()->create([
            'project_id' => $project->id,
            'progress' => 0
        ]);

        $response = $this->patchJson("/api/project-items/{$item->id}", [
            'progress' => 50,
            'status_text' => 'Potong'
        ]);

        $response->assertStatus(200);
        $this->assertEquals(50, $item->fresh()->progress);
        $this->assertEquals('Potong', $item->fresh()->status_text);
    }
}
