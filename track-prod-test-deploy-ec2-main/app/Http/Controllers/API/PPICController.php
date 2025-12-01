<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ProjectItem;
use Illuminate\Http\Request;

class PPICController extends Controller
{
    // Menetapkan divisi untuk 1 item
    public function assignDivisi(Request $request, $itemId)
    {
        $request->validate([
            'divisi' => 'required|in:KJAS,KPSA,SMB,ASD,UISA,SDB,DPSA,Supplier'
        ]);

        $item = ProjectItem::findOrFail($itemId);

        $item->update([
            'divisi' => $request->divisi,
        ]);

        return response()->json([
            'message' => 'Divisi berhasil ditetapkan.',
            'item' => $item
        ]);
    }

    // Menetapkan divisi untuk multiple items
    public function bulkAssignDivisi(Request $request)
    {
        $request->validate([
            'assignments' => 'required|array'
        ]);

        foreach ($request->assignments as $assign) {
            ProjectItem::where('id', $assign['item_id'])
                ->update(['divisi' => $assign['divisi']]);
        }

        return response()->json([
            'message' => 'Divisi berhasil ditetapkan untuk banyak item.'
        ]);
    }
}
