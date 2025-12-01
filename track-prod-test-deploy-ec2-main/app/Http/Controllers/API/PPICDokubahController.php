<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PPICDokubahController extends Controller
{
    /**
     * PPIC upload dokubah (pertama kali atau revisi).
     */
    public function uploadDokubah(Request $request, Project $project)
    {
        // Validasi
        $request->validate([
            'dokubah_file' => 'required|file|mimes:pdf,doc,docx,xlsx,xls|max:15000'
        ]);

        // Upload ke S3
        $file = $request->file('dokubah_file');
        $path = $file->store('dokubah', 's3');
        Storage::disk('s3')->setVisibility($path, 'public');
        $url = Storage::disk('s3')->url($path);

        // Tentukan status
        $status = $project->dokubah_status === 'not_uploaded'
            ? 'uploaded'
            : 'revised';

        // Update project
        $project->update([
            'dokubah_file' => $url,
            'dokubah_status' => $status,
        ]);

        return response()->json([
            'message' => 'Dokubah berhasil diupload.',
            'data' => $project
        ]);
    }

    /**
     * Download dokubah (client, gudang, ppic, marketing semua boleh melihat)
     */
    public function downloadDokubah(Project $project)
    {
        if (!$project->dokubah_file) {
            return response()->json(['message' => 'Belum ada dokubah'], 404);
        }

        return response()->json([
            'file_url' => $project->dokubah_file
        ]);
    }
}
