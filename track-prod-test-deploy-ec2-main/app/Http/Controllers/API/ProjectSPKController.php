<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProjectSPKController extends Controller
{
    // 1. Ambil Data SPK (Untuk ditampilkan di Frontend)
    public function show($projectId)
    {
        $project = Project::findOrFail($projectId);

        return response()->json([
            'success' => true,
            'data' => [
                'spk_number' => $project->spk_number,
                // Generate URL lengkap agar bisa diakses/didownload
                'spk_file_url' => $project->spk_file ? asset('storage/' . $project->spk_file) : null
            ]
        ]);
    }

    // 2. Upload / Simpan SPK
    public function uploadSPK(Request $request, $projectId)
    {
        $request->validate([
            'spk_number' => 'nullable|string|max:255',
            'spk_file'   => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240', // Max 10MB
        ]);

        $project = Project::findOrFail($projectId);

        // Update Nomor SPK (jika diisi)
        if ($request->filled('spk_number')) {
            $project->spk_number = $request->spk_number;
        }

        // Handle File Upload
        if ($request->hasFile('spk_file')) {
            // Hapus file lama jika ada (opsional, biar hemat storage)
            if ($project->spk_file && Storage::disk('public')->exists($project->spk_file)) {
                Storage::disk('public')->delete($project->spk_file);
            }

            // Simpan file baru
            $path = $request->file('spk_file')->store('projects/spk', 'public');
            $project->spk_file = $path;
        }

        $project->save();

        return response()->json([
            'message' => 'SPK berhasil disimpan.',
            'data' => [
                'spk_number' => $project->spk_number,
                'spk_file_url' => $project->spk_file ? asset('storage/' . $project->spk_file) : null
            ]
        ]);
    }
}