<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;

class ProjectApprovalController extends Controller
{
    /**
     * Marketing konfirmasi project
     * Semua project awalnya status = Pending
     * 
     * Custom Order  → Desain
     * MDL           → Waiting SPH
     */
    public function confirm(Request $request, $projectId)
    {
        $project = Project::findOrFail($projectId);

        // Hanya status Pending yang boleh dikonfirmasi
        if ($project->status !== 'Pending') {
            return response()->json([
                'error' => 'Project tidak berada pada status Pending.'
            ], 400);
        }

        // Tentukan alur berdasarkan order_type
        if ($project->order_type === 'custom') {
            $project->status = 'Desain';                    // masuk proses desain
        } elseif ($project->order_type === 'mdl') {
            $project->status = 'Waiting SPH';               // client harus upload SPH
        } else {
            return response()->json([
                'error' => 'order_type tidak valid pada project ini.'
            ], 400);
        }

        // Simpan informasi marketing yang mengonfirmasi
        $project->marketing_id = $request->user()->id;
        $project->save();

        return response()->json([
            'message' => 'Project berhasil dikonfirmasi.',
            'project_id' => $project->id,
            'next_status' => $project->status,
            'order_type' => $project->order_type,
        ], 200);
    }
}
