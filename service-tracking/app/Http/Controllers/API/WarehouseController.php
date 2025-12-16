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
            'material_status' => 'nullable|string',
            'material_date'   => 'nullable',
            'material_pic'    => 'nullable|string'
        ]);

        $item = ProjectItem::findOrFail($itemId);

        $dateInput = $request->input('material_date');
        $cleanDate = (!empty($dateInput) && $dateInput !== 'null') ? $dateInput : null;

        $item->update([
            'material_status' => $request->material_status,
            'material_date'   => $cleanDate,
            'material_pic'    => $request->material_pic
        ]);

        try { $this->recalculateProgress($item->project_id); } catch (\Throwable $e) { Log::warning("recalc after material update failed: ".$e->getMessage()); }

        return response()->json(['message' => 'Status bahan diperbarui', 'item' => $item]);
    }
}
