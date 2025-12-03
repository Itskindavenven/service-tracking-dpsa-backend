<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;

class CustomOrderController extends Controller
{
    public function create(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'ruang' => 'required|string|max:255',
            'keterangan' => 'required|string',
            'file' => 'nullable|file|max:20480'
        ]);

        // Simpan file
        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('custom_orders', 'public');
        }

        // Buat project baru
        $project = Project::create([
            'name'        => "Custom Order - " . $request->ruang,
            'description' => $request->keterangan,
            'file'        => $filePath,
            'client_id'   => $request->client_id,
            'marketing_id'=> null,       // jika null diperbolehkan
            'status'      => "Custom Request",
            'deadline'    => null,
            'progress'    => 0,
            'start_date'  => now(),
            'due_date'    => null,
        ]);

        return response()->json([
            'message' => 'Custom Order berhasil dibuat',
            'data'    => $project
        ], 201);
    }
}
