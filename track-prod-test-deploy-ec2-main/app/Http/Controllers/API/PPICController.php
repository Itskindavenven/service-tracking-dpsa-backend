<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ProjectItem;
use Illuminate\Http\Request;

class PPICController extends Controller
{
    // Assign Divisi per Item
    public function assignDivisi(Request $request, $itemId)
    {
        $request->validate([
            'divisi' => 'required|string|max:50' // Sesuaikan jika pakai enum
        ]);

        $item = ProjectItem::findOrFail($itemId);
        
        $item->update([
            'divisi' => $request->divisi
        ]);

        return response()->json([
            'message' => 'Divisi berhasil ditetapkan.',
            'item' => $item
        ]);
    }

    public function bulkAssignDivisi(Request $request)
    {
        $request->validate([
            'assignments' => 'required|array',
            'assignments.*.item_id' => 'required|exists:project_items,id',
            'assignments.*.divisi' => 'required|string'
        ]);

        foreach ($request->assignments as $assign) {
            ProjectItem::where('id', $assign['item_id'])
                ->update(['divisi' => $assign['divisi']]);
        }

        return response()->json(['message' => 'Semua divisi berhasil disimpan.']);
    }
}