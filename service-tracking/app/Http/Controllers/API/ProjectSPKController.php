<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Traits\RecalculateProjectProgress;
use Illuminate\Support\Facades\Log;

class ProjectSPKController extends Controller
{
    use RecalculateProjectProgress;

    public function show($projectId)
    {
        $project = Project::findOrFail($projectId);

        return response()->json([
            'success' => true,
            'data' => [
                'spk_number' => $project->spk_number,
                'spk_file_url' => $project->spk_file ? asset('storage/' . $project->spk_file) : null
            ]
        ]);
    }

    public function uploadSPK(Request $request, $projectId)
    {
        $request->validate([
            'spk_number' => 'nullable|string|max:255',
            'spk_file'   => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        $project = Project::findOrFail($projectId);

        if ($request->filled('spk_number')) {
            $project->spk_number = $request->spk_number;
        }

        if ($request->hasFile('spk_file')) {
            if ($project->spk_file && Storage::disk('public')->exists($project->spk_file)) {
                Storage::disk('public')->delete($project->spk_file);
            }
            $path = $request->file('spk_file')->store('projects/spk', 'public');
            $project->spk_file = $path;
        }

        $project->save();

        try { $this->recalculateProgress($project->id); } catch (\Throwable $e) { Log::warning("recalc after spk upload failed: ".$e->getMessage()); }

        return response()->json([
            'message' => 'SPK berhasil disimpan.',
            'data' => [
                'spk_number' => $project->spk_number,
                'spk_file_url' => $project->spk_file ? asset('storage/' . $project->spk_file) : null
            ]
        ]);
    }
}
