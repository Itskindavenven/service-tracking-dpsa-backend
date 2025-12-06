<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Quotation;

class QuotationController extends Controller
{
    // Ambil Data SPH Terakhir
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

    // Simpan / Update SPH
    public function store(Request $request, $projectId)
    {
        $request->validate([
            'sph_number' => 'required|string|max:255',
            'file' => 'nullable|file|mimes:pdf,doc,docx|max:10240', // Max 10MB
        ]);

        // Cari SPH lama atau buat baru
        $quotation = Quotation::firstOrNew(['project_id' => $projectId]);
        
        // Update Nomor SPH
        $quotation->sph_number = $request->sph_number;
        
        // Jika status masih kosong/draft, set ke sent (dikirim)
        if (!$quotation->status) {
            $quotation->status = 'sent';
        }

        // Handle File Upload
        if ($request->hasFile('file')) {
            // Hapus file lama jika ada
            if ($quotation->file_path && Storage::disk('public')->exists($quotation->file_path)) {
                Storage::disk('public')->delete($quotation->file_path);
            }

            $path = $request->file('file')->store('quotations', 'public');
            $quotation->file_path = $path;
        }

        $quotation->save();

        // Siapkan URL untuk response
        $quotation->file_url = $quotation->file_path 
            ? asset('storage/' . $quotation->file_path) 
            : null;

        return response()->json([
            'message' => 'SPH berhasil disimpan.',
            'data' => $quotation
        ]);
    }
}