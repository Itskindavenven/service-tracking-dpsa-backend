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
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'type' => 'required|string',
        ]);

        try {
            $project = Project::findOrFail($projectId);

            // 2. Upload File Sementara (Fast)
            if (!$request->hasFile('file')) {
                return response()->json(['message' => 'File tidak ditemukan.'], 422);
            }

            $file = $request->file('file');
            // Store in 'temp' folder first
            $tempPath = $file->store("temp/designs/{$projectId}", 'public');
            // Define final path for the job to move it to
            $finalPath = "designs/{$projectId}/" . $file->hashName();

            if (!$tempPath) {
                throw new \Exception("Gagal menyimpan file temporary.");
            }

            // 3. Simpan ke Database dengan status 'uploading'
            $design = Design::create([
                'project_id' => $projectId,
                'user_id' => Auth::id(),
                'title' => $request->title,
                'file_path' => $finalPath, // Job will ensure this path becomes valid
                'type' => $request->type,
                'status' => 'uploading', // New status indicating async process
                'studio_id' => Auth::id()
            ]);

            // 4. Dispatch Job for Background Processing
            \App\Jobs\ProcessDesignUpload::dispatch($design->id, $tempPath, $finalPath);

            // Update status project jika masih negosiasi (Optimistic update)
            if ($project->status === 'negotiation') {
                $project->update(['status' => 'designing']);
            }

            return response()->json([
                'message' => 'Desain sedang diproses di background',
                'data' => $design
            ], 202); // 202 Accepted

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