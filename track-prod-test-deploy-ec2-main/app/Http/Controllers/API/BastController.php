<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Models\Project;
use Illuminate\Http\Request;

class BastController extends Controller
{
    public function index(Project $project)
    {
        return response()->json(['data' => $project->basts]);
    }

    public function store(Request $request, Project $project)
    {
        $request->validate([
            'no_surat' => 'required|string',
            'date' => 'required|date',
            'file' => 'required|file|mimes:pdf,jpg,png|max:5120',
        ]);

        $path = $request->file('file')->store('basts', 'public');

        $bast = $project->basts()->create([
            'no_surat' => $request->no_surat,
            'date' => $request->date,
            'file_path' => $path,
            'status' => 'signed' // Asumsi admin upload yg sudah TTD
        ]);

        // Update project jadi completed jika BAST sudah ada
        $project->update(['status' => 'completed']);

        return response()->json(['message' => 'BAST berhasil diupload', 'data' => $bast]);
    }
}