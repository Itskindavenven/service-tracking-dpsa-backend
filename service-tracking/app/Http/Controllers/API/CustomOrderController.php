<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Spatie\Permission\Models\Role; // ← WAJIB

class CustomOrderController extends Controller
{
    public function create(Request $request)
    {
        $validated = $request->validate([
            'client_id'  => 'required|exists:clients,id',
            'ruang'      => 'required|string|max:255',
            'keterangan' => 'required|string',
            'file'       => 'nullable|file|max:20480',
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('custom_orders', 'public');
        }

        $project = Project::create([
            'name'        => strtoupper($request->ruang),
            'description' => $request->keterangan,
            'file'        => $filePath,
            'client_id'   => $request->client_id,
            'order_type'  => 'custom',
            'status'      => 'Pending',
            'progress'    => 0,
        ]);

        $generatedName =
            strtoupper($request->ruang) .
            '-CL' . $request->client_id .
            '-PR' . $project->id;

        $project->update([
            'name' => $generatedName
        ]);

        // Kirim notifikasi
        $marketingUsers = Role::findByName('Marketing', 'web')->users;
        foreach ($marketingUsers as $user) {
            $user->notify(new NewOrderNotification($project));
        }

        return response()->json([
            'message' => 'Custom Order berhasil dibuat',
            'data'    => $project
        ], 201);
    }
}
