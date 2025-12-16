<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class ClientProjectController extends Controller
{
    public function index(Request $request)
    {
        $clientId = $request->user()->client_id;

        if (!$clientId) {
            return response()->json(['message' => 'User ini bukan client'], 403);
        }

        $projects = Project::where('client_id', $clientId)
            ->with(['marketing'])
            ->get();

        return response()->json($projects);
    }
}
