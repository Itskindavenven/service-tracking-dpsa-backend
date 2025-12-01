<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectItem;
use App\Models\MDLItem;
use Illuminate\Http\Request;

class MDLOrderController extends Controller
{
    public function checkout(Request $request)
    {
        $request->validate([
            'items' => 'required|array'
        ]);

        $user = $request->user();

        $project = Project::create([
            'name'          => 'Order MDL - ' . now(),
            'client_id'     => $user->client_id,
            'order_type'    => 'mdl',
            'design_status' => 'none',
            'status'        => 'waiting_for_marketing'
        ]);

        foreach ($request->items as $id) {
            $mdl = MDLItem::find($id);
            if (!$mdl) continue;

            ProjectItem::create([
                'project_id' => $project->id,
                'ruang'      => $mdl->ruang,
                'item'       => $mdl->item,
                'satuan'     => $mdl->satuan,
                'panjang'    => $mdl->panjang,
                'lebar'      => $mdl->lebar,
                'tinggi'     => $mdl->tinggi,
                'harga'      => $mdl->harga,
                'foto'       => $mdl->foto,
            ]);
        }

        return response()->json([
            'message' => 'MDL order created successfully',
            'data' => $project
        ]);
    }
}
