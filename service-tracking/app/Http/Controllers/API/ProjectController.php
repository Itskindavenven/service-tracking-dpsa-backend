<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
// 👇 IMPORT TRAIT
use App\Traits\RecalculateProjectProgress;

class ProjectController extends Controller
{
    use RecalculateProjectProgress;

    use Illuminate\Support\Facades\Cache; // Added Cache Facade

    public function index(Request $request)
    {
        Gate::authorize("view project");

        // Cache Key based on request parameters (page, filters)
        // Using a short TTL (e.g., 60 seconds) for near-real-time data without hitting DB every millisecond
        $cacheKey = 'projects_list_' . md5(json_encode($request->all()));

        $projects = Cache::remember($cacheKey, 60, function () use ($request) {
            $query = Project::with(['marketing', 'client'])->latest();

            if ($request->has('client_id')) {
                $query->where('client_id', $request->client_id);
            }

            return $query->get();
        });

        return ProjectResource::collection($projects);
    }

    public function store(StoreProjectRequest $request)
    {
        $validatedData = $request->validated();
        $validatedData['marketing_id'] = auth()->id();
        $validatedData['status'] = 'Pending';

        $project = Project::create($validatedData);

        return response()->json([
            'message' => 'Proyek baru berhasil dibuat',
            'data' => $project
        ], 201);
    }

    public function show(Project $project)
    {
        Gate::authorize("view project");
        $project->load(['marketing', 'client', 'items', 'invoices']);
        return new ProjectResource($project);
    }

    public function update(UpdateProjectRequest $request, Project $project)
    {
        $validatedData = $request->validated();
        $project->update($validatedData);
        return new ProjectResource($project);
    }

    public function destroy(Project $project)
    {
        Gate::authorize(ability: "delete project");
        $project->delete();
        return response()->json(['message' => 'Proyek berhasil dihapus'], 200);
    }

    public function confirmMaterials(Project $project)
    {
        Gate::authorize('confirm materials');
        if ($project->status !== 'pending') {
            return response()->json(['message' => 'Proyek ini tidak dalam status menunggu konfirmasi bahan.'], 422);
        }
        $project->update(['status' => 'in_progress']);
        return response()->json(['message' => 'Confirmed', 'data' => new ProjectResource($project)]);
    }

    public function passQualityControl(Project $project)
    {
        Gate::authorize('update project status');
        if ($project->status !== 'in_progress') {
            return response()->json(['message' => 'Proyek ini belum selesai diproduksi.'], 422);
        }
        $project->update(['status' => 'delivery']);
        return response()->json(['message' => 'QC Passed', 'data' => new ProjectResource($project)]);
    }

    public function projectsByClient(Request $request)
    {
        $user = auth()->user();
        $clientId = $user->client_id;

        if (!$clientId) {
            return response()->json(['message' => 'User tidak terkait dengan client manapun.'], 404);
        }

        $projects = Project::where('client_id', $clientId)
            ->select('id', 'spk_number', 'status', 'progress')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'client_name' => $user->client?->name,
            'projects' => $projects,
        ]);
    }

    public function updateDesignProgress(Request $request, $id)
    {
        $request->validate([
            'progress' => 'required|integer|min:0|max:100'
        ]);

        $project = Project::findOrFail($id);
        $project->update(['design_progress' => $request->progress]);

        // CALL TRAIT
        $this->recalculateProgress($id);

        return response()->json([
            'message' => 'Progress desain disimpan',
            'progress' => $project->design_progress
        ]);
    }
    /**
     * Sinkronisasi Progress dari Frontend ke Database
     */
    public function syncProgress(Request $request, $id)
    {
        $request->validate([
            'progress' => 'required|integer|min:0|max:100'
        ]);

        $project = Project::findOrFail($id);
        $progress = (int) $request->progress;

        // Logika Status Sederhana (Hanya update status jika perlu)
        $status = $project->status;

        if ($progress == 100) {
            $status = 'Completed';
        } elseif ($progress > 0) {
            // Ubah ke On Progress jika masih status awal
            if (in_array($status, ['Pending', 'WAITING SPH'])) {
                $status = 'On Progress';
            }
        }

        // Simpan langsung ke database
        $project->update([
            'progress' => $progress,
            'status' => $status
        ]);

        return response()->json(['message' => 'Progress synced', 'progress' => $progress]);
    }
}