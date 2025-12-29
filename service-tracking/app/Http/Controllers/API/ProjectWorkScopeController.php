<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectWorkScope;
use App\Models\WorkScope;
use App\Http\Resources\ProjectWorkScopeResource;
use Illuminate\Http\Request;

class ProjectWorkScopeController extends Controller
{
    /**
     * Get work scopes for a project
     * GET /api/projects/{projectId}/work-scopes?module=design
     */
    public function index(Request $request, $projectId)
    {
        $query = ProjectWorkScope::where('project_id', $projectId)
            ->with(['workScope', 'completedByUser']);

        // Filter by module if provided
        if ($request->has('module')) {
            $query->module($request->module);
        }

        // Order by work_scope order_index
        $query->join('work_scopes', 'project_work_scopes.work_scope_id', '=', 'work_scopes.id')
            ->orderBy('work_scopes.order_index')
            ->select('project_work_scopes.*');

        $workScopes = $query->get();

        return ProjectWorkScopeResource::collection($workScopes);
    }

    /**
     * Assign work scope templates to a project
     * POST /api/projects/{projectId}/work-scopes/assign
     */
    public function assign(Request $request, $projectId)
    {
        $validated = $request->validate([
            'module' => 'required|string',
            'work_scope_ids' => 'nullable|array',
            'work_scope_ids.*' => 'exists:work_scopes,id'
        ]);

        $project = Project::findOrFail($projectId);

        // If specific IDs provided, use those. Otherwise, get all active for module
        if (isset($validated['work_scope_ids'])) {
            $workScopes = WorkScope::whereIn('id', $validated['work_scope_ids'])->get();
        } else {
            $workScopes = WorkScope::active()
                ->module($validated['module'])
                ->ordered()
                ->get();
        }

        $created = [];
        foreach ($workScopes as $workScope) {
            // Use updateOrCreate to avoid duplicates
            $projectWorkScope = ProjectWorkScope::updateOrCreate(
                [
                    'project_id' => $projectId,
                    'work_scope_id' => $workScope->id
                ],
                [
                    'is_completed' => false
                ]
            );
            $created[] = $projectWorkScope;
        }

        return response()->json([
            'message' => 'Work scopes assigned successfully',
            'count' => count($created),
            'data' => ProjectWorkScopeResource::collection($created)
        ]);
    }

    /**
     * Toggle completion status of a work scope
     * PUT /api/projects/{projectId}/work-scopes/{id}/toggle
     */
    public function toggle(Request $request, $projectId, $id)
    {
        $projectWorkScope = ProjectWorkScope::where('project_id', $projectId)
            ->findOrFail($id);

        $newStatus = !$projectWorkScope->is_completed;

        $projectWorkScope->update([
            'is_completed' => $newStatus,
            'completed_at' => $newStatus ? now() : null,
            'completed_by' => $newStatus ? auth()->id() : null,
            'notes' => $request->input('notes', $projectWorkScope->notes)
        ]);

        // Recalculate module progress
        $module = $projectWorkScope->workScope->module;
        $progress = $this->calculateProgress($projectId, $module);

        return response()->json([
            'message' => 'Work scope updated successfully',
            'data' => new ProjectWorkScopeResource($projectWorkScope->load(['workScope', 'completedByUser'])),
            'progress' => $progress
        ]);
    }

    /**
     * Get progress summary for a project
     * GET /api/projects/{projectId}/work-scopes/progress
     */
    public function progress($projectId)
    {
        $modules = ['design', 'production', 'delivery', 'finance'];
        $summary = [];

        foreach ($modules as $module) {
            $progress = $this->calculateProgress($projectId, $module);
            $summary[$module] = $progress;
        }

        return response()->json([
            'project_id' => $projectId,
            'progress' => $summary
        ]);
    }

    /**
     * Calculate progress for a specific module
     */
    private function calculateProgress($projectId, $module)
    {
        $scopes = ProjectWorkScope::where('project_id', $projectId)
            ->module($module)
            ->get();

        if ($scopes->isEmpty()) {
            return 0;
        }

        $total = $scopes->count();
        $completed = $scopes->where('is_completed', true)->count();

        return round(($completed / $total) * 100);
    }
}
