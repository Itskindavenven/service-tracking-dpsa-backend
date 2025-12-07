<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ProjectItem;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index($projectId)
    {
        $items = ProjectItem::where('project_id', $projectId)
            ->where('divisi', 'DPSA') 
            ->get();

        return response()->json(['data' => $items]);
    }

    public function updateMaterialStatus(Request $request, $itemId)
    {
        // Validasi
        $request->validate([
            'material_status' => 'nullable|string',
            'material_date'   => 'nullable', 
            'material_pic'    => 'nullable|string'
        ]);

        $item = ProjectItem::findOrFail($itemId);

        // Validasi Divisi
        if ($item->divisi !== 'DPSA') {
            return response()->json(['message' => 'Bukan item DPSA'], 403);
        }

        // SANITASI DATA TANGGAL
        $dateInput = $request->input('material_date');
        $cleanDate = (!empty($dateInput) && $dateInput !== 'null') ? $dateInput : null;

        $item->update([
            'material_status' => $request->material_status,
            'material_date'   => $cleanDate,
            'material_pic'    => $request->material_pic
        ]);

        return response()->json([
            'message' => 'Status bahan diperbarui',
            'item' => $item
        ]);
    }
}