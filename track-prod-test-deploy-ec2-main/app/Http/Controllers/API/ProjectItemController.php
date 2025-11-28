<?php

// namespace App\Http\Controllers\API;

// use App\Http\Controllers\Controller;
// use App\Http\Requests\UpdateProjectItemRequest;
// use App\Models\ProjectItem;
// use App\Models\Project;

// class ProjectItemController extends Controller
// {
//     /**
//      * Update the specified resource in storage.
//      */
//     public function update(UpdateProjectItemRequest $request, ProjectItem $projectItem)
//     {
//         $projectItem->update($request->validated());

//         // Ambil parent project
//         $project = $projectItem->project;
//         // Hitung rata-rata progress dari semua item milik project ini
//         $averageProgress = $project->items()->avg('progress');
//         // Update progress project utama
//         $project->update(['progress' => round($averageProgress)]);

//         return response()->json([
//             'message' => 'Progress item berhasil diperbarui.',
//             'data' => $projectItem,
//         ]);
//     }
// }

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectItemRequest;
use App\Http\Requests\UpdateProjectItemRequest;
use App\Http\Resources\ProjectItemResource;
use App\Models\Project;
use App\Models\ProjectItem;
use Illuminate\Support\Facades\Gate;

class ProjectItemController extends Controller
{
    /**
     * Menampilkan semua item milik sebuah proyek.
     */
    public function index(Project $project)
    {
        Gate::authorize('view project');
        return ProjectItemResource::collection($project->items);
    }

    /**
     * Membuat item baru untuk sebuah proyek.
     */
    public function store(StoreProjectItemRequest $request, Project $project)
    {
        $item = $project->items()->create($request->validated());
        return response()->json(new ProjectItemResource($item), 201);
    }

    /**
     * Menampilkan detail satu item.
     */
    public function show(ProjectItem $projectItem)
    {
        Gate::authorize('view project');
        return new ProjectItemResource($projectItem);
    }

    /**
     * Mengubah data item (progress oleh Produksi, atau detail oleh Marketing).
     */
    public function update(UpdateProjectItemRequest $request, ProjectItem $projectItem)
    {
        if (!auth()->user()->can('manage project items') && !auth()->user()->can('update project progress')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $projectItem->update($request->validated());

        if ($request->has('progress')) {
            $project = $projectItem->project;
            $averageProgress = $project->items()->avg('progress');
            $project->update(['progress' => round($averageProgress)]);
        }

        return new ProjectItemResource($projectItem);
    }

    /**
     * Menghapus item dari proyek.
     */
    public function destroy(ProjectItem $projectItem)
    {
        Gate::authorize('manage project items');
        $projectItem->delete();
        return response()->noContent();
    }
}
