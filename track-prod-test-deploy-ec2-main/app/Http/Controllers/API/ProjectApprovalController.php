<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectApprovalController extends Controller
{
    public function approve(Request $request, $id)
    {
        $request->validate([
            'sph_file' => 'required|file|mimes:pdf,jpg,png,jpeg|max:5000'
        ]);

        $project = Project::findOrFail($id);

        $path = $request->file('sph_file')->store('sph', 'public');

        $project->approval_status = 'approved';
        $project->sph_file = $path;
        $project->status = 'approved';
        $project->save();

        return response()->json([
            'message' => 'SPH uploaded & project approved',
            'data' => $project
        ]);
    }
}
