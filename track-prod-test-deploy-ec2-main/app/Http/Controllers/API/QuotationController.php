<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Quotation;
use App\Traits\RecalculateProjectProgress; // Import Trait

class QuotationController extends Controller
{
    use RecalculateProjectProgress; // Gunakan Trait

    public function show($projectId)
    {
        $quotation = Quotation::where('project_id', $projectId)->latest()->first();
        
        if ($quotation) {
            $quotation->file_url = $quotation->file_path 
                ? asset('storage/' . $quotation->file_path) 
                : null;
        }

        return response()->json(['data' => $quotation]);
    }

    public function store(Request $request, $projectId)
    {
        $request->validate([
            'sph_number' => 'required|string|max:255',
            'file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
        ]);

        $quotation = Quotation::firstOrNew(['project_id' => $projectId]);
        $quotation->sph_number = $request->sph_number;
        
        if (!$quotation->status) {
            $quotation->status = 'sent';
        }

        if ($request->hasFile('file')) {
            if ($quotation->file_path && Storage::disk('public')->exists($quotation->file_path)) {
                Storage::disk('public')->delete($quotation->file_path);
            }
            $path = $request->file('file')->store('quotations', 'public');
            $quotation->file_path = $path;
        }

        $quotation->save();

        // HITUNG ULANG PROGRESS (PENTING: Gunakan ID Project, bukan ID Quotation)
        $this->recalculateProgress($projectId);

        $quotation->file_url = $quotation->file_path ? asset('storage/' . $quotation->file_path) : null;

        return response()->json([
            'message' => 'SPH berhasil disimpan.',
            'data' => $quotation
        ]);
    }
}