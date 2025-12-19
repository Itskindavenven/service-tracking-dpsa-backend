<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Design;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DesignController extends Controller
{
    use ApiResponse;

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

        return $this->success($data, 'Designs retrieved successfully');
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
                return $this->validationError(['file' => ['File tidak ditemukan']], 'File is required');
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

            return $this->accepted($design, 'Desain sedang diproses di background');

        } catch (\Exception $e) {
            Log::error("Upload Design Error: " . $e->getMessage());
            throw $e; // Let global handler handle it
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
    public function show($id)
    {
        $design = Design::with('user')->findOrFail($id);
        return response()->json(['data' => $design]);
    }

    public function myTasks(Request $request)
    {
        $user = Auth::user();
        // Assuming 'studios' see designs assigned to them (user_id or studio_id?)
        // Migration has 'user_id' and 'studio_id'. We should check both or prefer user_id.
        // Test sets user_id.
        $designs = Design::where('user_id', $user->id)
            ->orWhere('studio_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $designs]);
    }

    public function uploadFinalDesign(Request $request, $id)
    {
        $request->validate([
            'final_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        $design = Design::findOrFail($id);

        if ($request->hasFile('final_file')) {
            // Delete old file if exists?
            // if ($design->file_path && Storage::disk('public')->exists($design->file_path)) {
            //    Storage::disk('public')->delete($design->file_path);
            // }

            $path = $request->file('final_file')->store("designs/{$design->project_id}/final", 'public');

            $design->update([
                'file_path' => $path,
                'status' => 'pending_review',
                'type' => 'final'
            ]);

            return response()->json(['message' => 'Desain final diupload', 'data' => $design]);
        }

        return response()->json(['message' => 'File tidak ditemukan'], 422);
    }

    public function approveDesign($id)
    {
        $design = Design::findOrFail($id);
        $design->update([
            'status' => 'approved',
            'approved_at' => now()
        ]);

        $project = Project::find($design->project_id);
        if ($project) {
            if ($project->status === 'designing' || $project->status === 'negotiation') {
                $project->status = 'pending';
                $project->save();
            }
        }

        return response()->json(['message' => 'Desain disetujui', 'data' => $design]);
    }

    public function requestRevision(Request $request, $id)
    {
        $request->validate(['notes' => 'required|string']);

        $design = Design::findOrFail($id);
        $design->update([
            'status' => 'revision_required',
            // Store notes? Maybe in a separate table 'design_revisions' or just log it.
            // For simplicity, we just update status here.
        ]);

        return response()->json(['message' => 'Revisi diminta', 'data' => $design]);
    }
}