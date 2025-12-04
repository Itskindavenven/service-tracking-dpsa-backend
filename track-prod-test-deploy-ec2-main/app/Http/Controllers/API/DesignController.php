<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Design;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DesignController extends Controller
{
    public function index($projectId)
    {
        $designs = Design::where('project_id', $projectId)
            ->with('user')
            ->latest()
            ->get();

        $data = $designs->map(function ($design) {
            return [
                'id' => $design->id,
                'title' => $design->title,
                'file_url' => asset('storage/' . $design->file_path),
                'type' => $design->type,
                'status' => $design->status,
                'uploader' => $design->user->name ?? 'Unknown',
                'created_at' => $design->created_at->format('d M Y H:i'),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function store(Request $request, $projectId)
    {
        // 1. Validasi
        $request->validate([
            'title' => 'required|string|max:255',
            // Pastikan max size cukup besar (10MB = 10240KB)
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240', 
            'type' => 'required|string',
        ]);

        try {
            $project = Project::findOrFail($projectId);

            // 2. Upload File
            if (!$request->hasFile('file')) {
                return response()->json(['message' => 'File tidak ditemukan.'], 422);
            }

            $file = $request->file('file');
            // Simpan di folder: public/designs/{project_id}
            $path = $file->store("designs/{$projectId}", 'public');

            if (!$path) {
                throw new \Exception("Gagal menyimpan file ke storage.");
            }

            // 3. Simpan ke Database
            $design = Design::create([
                'project_id' => $projectId,
                'user_id' => Auth::id(),
                'title' => $request->title,
                'file_path' => $path,
                'type' => $request->type,
                'status' => 'pending',
                'studio_id' => Auth::id()
            ]);

            // Update status project jika masih negosiasi
            if ($project->status === 'negotiation') {
                $project->update(['status' => 'designing']);
            }

            return response()->json([
                'message' => 'Desain berhasil diupload',
                'data' => $design
            ], 201);

        } catch (\Exception $e) {
            Log::error("Upload Design Error: " . $e->getMessage());
            return response()->json([
                'message' => 'Gagal upload: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        $design = Design::findOrFail($id);
        
        if (Storage::disk('public')->exists($design->file_path)) {
            Storage::disk('public')->delete($design->file_path);
        }

        $design->delete();

        return response()->json(['message' => 'Desain dihapus']);
    }
}