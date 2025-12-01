<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProjectSPKController extends Controller
{
    public function uploadSPK(Request $request, Project $project)
    {
        // 1. Validasi role — hanya marketing PIC
        if (auth()->id() !== $project->marketing_id) {
            return response()->json([
                'message' => 'Anda tidak berwenang mengupload SPK untuk proyek ini.'
            ], 403);
        }

        // 2. Validasi input
        $request->validate([
            'spk_number' => 'required|string|max:255',
            'spk_file'   => 'required|file|mimes:pdf,jpg,jpeg,png|max:10000'
        ]);

        // 3. Upload file SPK ke S3
        $path = $request->file('spk_file')->store('spk', 's3');
        Storage::disk('s3')->setVisibility($path, 'public');
        $url = Storage::disk('s3')->url($path);

        // 4. Simpan ke database
        $project->update([
            'spk_number' => $request->spk_number,
            'spk_file'   => $url,
            'status'     => 'spk_uploaded', // stage baru
        ]);

        return response()->json([
            'message' => 'SPK berhasil di-upload.',
            'data'    => $project
        ]);
    }
}
