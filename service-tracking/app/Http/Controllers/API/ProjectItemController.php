<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Traits\RecalculateProjectProgress;

class ProjectItemController extends Controller
{
    use RecalculateProjectProgress;

    public function index(Request $request, $projectId)
    {
        try {
            $id = ($projectId instanceof Project) ? $projectId->id : $projectId;
            $items = ProjectItem::where('project_id', $id)->latest()->get();

            return response()->json(['success' => true, 'data' => $items], 200);
        } catch (\Throwable $e) {
            Log::error('ProjectItem index error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request, $projectId)
    {
        $id = ($projectId instanceof Project) ? $projectId->id : $projectId;
        $project = Project::find($id);
        if (!$project)
            return response()->json(['success' => false, 'message' => 'Project not found'], 404);

        $validator = \Validator::make($request->all(), [
            'name' => 'required|string',
            'quantity' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $item = $project->items()->create([
                'item' => $request->name,
                'keterangan' => $request->description ?? '-',
                'jumlah' => $request->quantity,
                'status' => 'Menunggu PPIC',
                'progress' => 0,
                'harga' => 0,
                // Default fields
                'ruang' => 'Umum',
                'panjang' => 0,
                'lebar' => 0,
                'tinggi' => 0,
                'satuan' => 'Unit'
            ]);

            try {
                $this->recalculateProgress($project->id);
            } catch (\Throwable $e) {
                Log::warning("recalc failed: " . $e->getMessage());
            }

            return response()->json(['success' => true, 'message' => 'Item berhasil ditambahkan', 'data' => $item], 201);
        } catch (\Throwable $e) {
            Log::error('Store Item Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function bulkStore(Request $request, $projectId)
    {
        $id = ($projectId instanceof Project) ? $projectId->id : $projectId;
        $project = Project::find($id);
        if (!$project)
            return response()->json(['success' => false, 'message' => 'Project not found'], 404);

        $validator = \Validator::make($request->all(), [
            'items' => 'required|array',
            'items.*.item' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();
            foreach ($request->items as $row) {
                $project->items()->create([
                    'ruang' => $row['ruang'] ?? 'Umum',
                    'item' => $row['item'],
                    'panjang' => isset($row['p']) ? (float) $row['p'] : 0,
                    'lebar' => isset($row['l']) ? (float) $row['l'] : 0,
                    'tinggi' => isset($row['t']) ? (float) $row['t'] : 0,
                    'satuan' => $row['sat'] ?? 'Unit',
                    'harga' => 0,
                    'keterangan' => $row['keterangan'] ?? '-',
                    'status' => 'Menunggu PPIC',
                    'jumlah' => 1,
                    'progress' => 0
                ]);
            }
            DB::commit();

            // recalc
            try {
                $this->recalculateProgress($project->id);
            } catch (\Throwable $e) {
                Log::warning("recalc after bulkStore failed: " . $e->getMessage());
            }

            return response()->json(['success' => true, 'message' => 'Berhasil menyimpan'], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Bulk Store Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $projectItem = ProjectItem::findOrFail($id);

        $data = $request->validate([
            'progress' => 'sometimes|integer|min:0|max:100',
            'status' => 'sometimes|string',
            'status_text' => 'sometimes|string'
        ]);

        if ($request->has('progress')) {
            $progress = (int) $request->progress;
            if ($progress == 100)
                $data['status'] = 'production_done';
            elseif ($progress > 0)
                $data['status'] = 'production_process';
            else
                $data['status'] = 'production_pending';
        }

        $projectItem->update($data);

        try {
            $this->recalculateProgress($projectItem->project_id);
        } catch (\Throwable $e) {
            Log::warning("recalc after item update failed: " . $e->getMessage());
        }

        return response()->json(['message' => 'Updated', 'data' => $projectItem]);
    }

    public function destroy($id)
    {
        try {
            $item = ProjectItem::findOrFail($id);
            $projectId = $item->project_id;
            $item->delete();

            try {
                $this->recalculateProgress($projectId);
            } catch (\Throwable $e) {
                Log::warning("recalc after delete failed: " . $e->getMessage());
            }

            return response()->json(['success' => true, 'message' => 'Item dihapus']);
        } catch (\Throwable $e) {
            Log::error("ProjectItem destroy error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal hapus'], 500);
        }
    }
}
