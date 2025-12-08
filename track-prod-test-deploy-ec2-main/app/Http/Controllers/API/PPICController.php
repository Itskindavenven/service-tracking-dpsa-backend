<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ProjectItem;
use Illuminate\Http\Request;
use App\Traits\RecalculateProjectProgress;
use Illuminate\Support\Facades\Log;

class PPICController extends Controller
{
    use RecalculateProjectProgress;

    public function assignDivisi(Request $request, $itemId)
    {
        $request->validate(['divisi' => 'required|string|max:50']);

        $item = ProjectItem::findOrFail($itemId);
        $item->update(['divisi' => $request->divisi]);

        try { $this->recalculateProgress($item->project_id); } catch (\Throwable $e) { Log::warning("recalc after assignDivisi failed: ".$e->getMessage()); }

        return response()->json(['message' => 'Divisi berhasil ditetapkan.', 'item' => $item]);
    }

    public function bulkAssignDivisi(Request $request)
    {
        $request->validate([
            'assignments' => 'required|array',
            'assignments.*.item_id' => 'required|exists:project_items,id',
            'assignments.*.divisi' => 'required|string'
        ]);

        $projectId = null;
        foreach ($request->assignments as $assign) {
            $item = ProjectItem::find($assign['item_id']);
            if ($item) {
                $item->update(['divisi' => $assign['divisi']]);
                $projectId = $item->project_id;
            }
        }

        if ($projectId) {
            try { $this->recalculateProgress($projectId); } catch (\Throwable $e) { Log::warning("recalc after bulkAssign failed: ".$e->getMessage()); }
        }

        return response()->json(['message' => 'Semua divisi berhasil disimpan.']);
    }
}
