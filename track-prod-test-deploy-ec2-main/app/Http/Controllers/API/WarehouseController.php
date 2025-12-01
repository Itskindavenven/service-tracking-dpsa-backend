<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ProjectItem;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function updateMaterialStatus(Request $request, $itemId)
    {
        $request->validate([
            'material_status' => 'required|in:waiting,completed'
        ]);

        $item = ProjectItem::findOrFail($itemId);

        if ($item->divisi !== 'DPSA') {
            return response()->json([
                'message' => 'Gudang hanya memproses item dari divisi DPSA.'
            ], 403);
        }

        $item->update([
            'material_status' => $request->material_status
        ]);

        return response()->json([
            'message' => 'Status bahan berhasil diperbarui.',
            'item' => $item
        ]);
    }
}
