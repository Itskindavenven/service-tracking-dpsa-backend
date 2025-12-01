<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Design;
use App\Models\Project;
use App\Models\DesignRevision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\DesignResource;

class DesignController extends Controller
{
    /**
     * Upload desain awal oleh marketing (menugaskan studio)
     */
    public function uploadInitialDesign(Request $request, Project $project)
    {
        if (auth()->id() !== $project->marketing_id) {
            return response()->json(['message' => 'Anda bukan marketing proyek ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'initial_file' => 'required|file|mimes:jpg,jpeg,png,pdf,zip,rar|max:10240',
            'studio_id'    => 'required|exists:users,id',
        ]);

        if ($validator->fails()) return response()->json($validator->errors(), 422);

        if ($project->design) {
            return response()->json(['message' => 'Desain sudah ada.'], 409);
        }

        // Upload ke S3
        $path = $request->file('initial_file')->store('designs/initial', 's3');
        Storage::disk('s3')->setVisibility($path, 'public');

        $design = Design::create([
            'project_id'        => $project->id,
            'studio_id'         => $request->studio_id,
            'initial_file_path' => Storage::disk('s3')->url($path),
            'status'            => 'in_progress'
        ]);

        $project->update([
            'design_status' => 'in_progress',
            'status'        => 'design_in_progress',
        ]);

        return response()->json([
            'message' => 'Desain awal berhasil di-upload.',
            'data' => $design
        ], 201);
    }

    /**
     * Studio upload desain final
     */
    public function uploadFinalDesign(Request $request, Design $design)
    {
        if (auth()->id() !== $design->studio_id) {
            return response()->json(['message' => 'Anda tidak berwenang.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'final_file' => 'required|file|mimes:jpg,jpeg,png,pdf,zip,rar|max:10240',
        ]);

        if ($validator->fails()) return response()->json($validator->errors(), 422);

        // Upload ke S3
        $path = $request->file('final_file')->store('designs/final', 's3');
        Storage::disk('s3')->setVisibility($path, 'public');

        $design->update([
            'final_file_path' => Storage::disk('s3')->url($path),
            'status'          => 'pending_marketing_review'
        ]);

        $design->project->update([
            'status'        => 'waiting_marketing_review',
            'design_status' => 'waiting_review',
        ]);

        return response()->json([
            'message' => 'Desain final berhasil di-upload.',
            'data'    => new DesignResource($design)
        ]);
    }

    /**
     * Marketing approve desain
     */
    public function approveDesign(Design $design)
    {
        // Pastikan yang approve adalah marketing proyek
        if (auth()->id() !== $design->project->marketing_id) {
            return response()->json(['message' => 'Anda bukan marketing proyek ini.'], 403);
        }

        if (!$design->final_file_path) {
            return response()->json(['message' => 'Desain final belum di-upload.'], 422);
        }

        $design->update([
            'status'      => 'approved',
            'approved_at' => now()
        ]);

        $design->project->update([
            'design_status' => 'approved',
            'status'        => 'waiting_for_sph' // Client akan upload SPH
        ]);

        return response()->json([
            'message' => 'Desain disetujui oleh marketing.',
            'data'    => new DesignResource($design)
        ]);
    }

    /**
     * Marketing meminta revisi desain
     */
    public function requestRevision(Request $request, Design $design)
    {
        if (auth()->id() !== $design->project->marketing_id) {
            return response()->json(['message' => 'Anda bukan marketing proyek ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'revision_notes' => 'required|string',
        ]);
        if ($validator->fails()) return response()->json($validator->errors(), 422);

        // Buat entri revisi
        $revision = DesignRevision::create([
            'design_id'       => $design->id,
            'revision_notes'  => $request->revision_notes,
            'revision_number' => $design->revisions()->count() + 1
        ]);

        $design->update(['status' => 'revision_required']);

        $design->project->update([
            'status'        => 'revision_in_progress',
            'design_status' => 'revision_required'
        ]);

        return response()->json([
            'message' => 'Revisi telah dicatat.',
            'data'    => $revision
        ], 201);
    }

    /**
     * Show detail design
     */
    public function show(Design $design)
    {
        $design->load(['project.client', 'studio', 'revisions']);
        return new DesignResource($design);
    }
}
