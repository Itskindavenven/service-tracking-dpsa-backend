<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ProjectItem;
use Illuminate\Http\Request;
use App\Traits\RecalculateProjectProgress;
use Illuminate\Support\Facades\Log;

class WarehouseController extends Controller
{
    use RecalculateProjectProgress;

    public function index($projectId)
    {
        $items = ProjectItem::where('project_id', $projectId)
            ->whereNotNull('divisi')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function updateMaterialStatus(Request $request, $itemId)
    {
        $request->validate([
            'status' => 'required|string',
        ]);

        $item = ProjectItem::findOrFail($itemId);

        $item->update([
            'material_status' => $request->status,
        ]);

        try {
            $this->recalculateProgress($item->project_id);
        } catch (\Throwable $e) {
            Log::warning("recalc after material update failed: " . $e->getMessage());
        }

        return response()->json(['message' => 'Status bahan diperbarui', 'item' => $item]);
    }
}
