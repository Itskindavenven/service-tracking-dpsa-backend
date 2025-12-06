<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProjectSPKController extends Controller
{
    // Upload & Simpan SPK
    public function uploadSPK(Request $request, $projectId)
    {
        // 1. Validasi
        $request->validate([
            'spk_number' => 'nullable|string|max:255',
            'spk_file'   => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240' // Max 10MB
        ]);

        $project = Project::findOrFail($projectId);

        // 2. Simpan Nomor SPK
        if ($request->filled('spk_number')) {
            $project->spk_number = $request->spk_number;
        }

        // 3. Upload File (Jika ada)
        if ($request->hasFile('spk_file')) {
            // Hapus file lama jika ada (optional, biar hemat storage)
            if ($project->spk_file) {
                // Logika hapus file lama (tergantung path Anda menyimpan full url atau path relative)
                // Storage::disk('public')->delete($project->spk_file); 
            }

            // Simpan ke storage 'public/spk'
            $path = $request->file('spk_file')->store('spk', 'public');
            $project->spk_file = $path; // Simpan path-nya saja
        }

        // 4. Update Status (Optional: hanya jika file sudah ada)
        if ($project->spk_file) {
            // Jangan ubah status 'in_progress' atau 'completed' kembali ke 'spk_uploaded'
            if (!in_array($project->status, ['in_progress', 'production', 'delivery', 'completed'])) {
                $project->status = 'spk_uploaded';
            }
        }

        $project->save();

        // 5. Kembalikan Response dengan URL Lengkap
        return response()->json([
            'message' => 'SPK berhasil disimpan.',
            'data' => [
                'spk_number' => $project->spk_number,
                'spk_file_url' => $project->spk_file ? asset('storage/' . $project->spk_file) : null,
                'status' => $project->status
            ]
        ]);
    }
    
    // Ambil Data SPK
    public function show($projectId)
    {
        $project = Project::findOrFail($projectId);
        
        return response()->json([
            'data' => [
                'spk_number' => $project->spk_number,
                'spk_file_url' => $project->spk_file ? asset('storage/' . $project->spk_file) : null,
                'status' => $project->status
            ]
        ]);
    }
}