<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PPICDokubahController extends Controller
{
    // Ambil Data Dokubah (Status & File)
    public function show($projectId)
    {
        $project = Project::findOrFail($projectId);
        
        return response()->json([
            'data' => [
                'dokubah_status' => $project->dokubah_status ?? 'not_uploaded',
                'file_url' => $project->dokubah_file 
                    ? asset('storage/' . $project->dokubah_file) 
                    : null
            ]
        ]);
    }

    // Upload Dokubah
    public function uploadDokubah(Request $request, Project $project)
    {
        $request->validate([
            'dokubah_file' => 'required|file|mimes:pdf,doc,docx,xlsx,xls,jpg,png|max:15360' // Max 15MB
        ]);

        // Hapus file lama jika ada
        if ($project->dokubah_file && Storage::disk('public')->exists($project->dokubah_file)) {
            Storage::disk('public')->delete($project->dokubah_file);
        }

        // Upload ke 'public/dokubah'
        $path = $request->file('dokubah_file')->store('dokubah', 'public');
        $url = asset('storage/' . $path);

        // Tentukan status
        $status = ($project->dokubah_status === 'not_uploaded') ? 'uploaded' : 'revised';

        $project->update([
            'dokubah_file' => $path,
            'dokubah_status' => $status,
        ]);

        return response()->json([
            'message' => 'Dokubah berhasil diupload.',
            'data' => [
                'dokubah_status' => $status,
                'file_url' => asset('storage/' . $path)
            ]
        ]);
    }
}