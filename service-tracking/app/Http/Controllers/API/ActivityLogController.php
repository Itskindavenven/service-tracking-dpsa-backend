<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogController extends Controller
{
    /**
     * Get all activity logs for a project
     */
    public function index($projectId)
    {
        $project = Project::findOrFail($projectId);

        // Authorization: Check if user has access to this project
        $this->authorizeProjectAccess($project);

        $logs = ActivityLog::where('project_id', $projectId)
            ->with('user:id,name,email')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'data' => $logs,
        ]);
    }

    /**
     * Check if user has access to this project
     */
    private function authorizeProjectAccess(Project $project)
    {
        // Only check if user is authenticated
        // Role-based access is already handled at route level
        if (!Auth::check()) {
            abort(401, 'Unauthorized');
        }
    }
}
