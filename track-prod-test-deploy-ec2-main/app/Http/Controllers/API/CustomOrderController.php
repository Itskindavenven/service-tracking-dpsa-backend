<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class CustomOrderController extends Controller
{
    public function create(Request $request)
    {
        $request->validate([
            'room_description' => 'required|string'
        ]);

        $user = $request->user();

        $project = Project::create([
            'name'          => 'Custom Project - ' . now(),
            'client_id'     => $user->client_id,
            'order_type'    => 'custom',
            'design_status' => 'waiting',
            'status'        => 'waiting_for_design',
            'description'   => $request->room_description
        ]);

        return response()->json([
            'message' => 'Custom project created',
            'data' => $project
        ]);
    }
}
