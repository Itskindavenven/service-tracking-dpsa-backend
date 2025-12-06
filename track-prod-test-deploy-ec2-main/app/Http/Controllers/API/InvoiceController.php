<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    // --- INVOICE SECTION (TIDAK ADA PERUBAHAN) ---

    public function index($projectId)
    {
        $invoices = Invoice::where('project_id', $projectId)->latest()->get();
        return response()->json(['data' => $invoices]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'termin' => 'required|string',
            'amount' => 'required|numeric',
            'due_date' => 'required|date',
        ]);

        try {
            $invoice = Invoice::create([
                'project_id' => $request->project_id,
                'finance_id' => Auth::id(),
                'invoice_number' => 'INV-' . time(),
                'termin' => $request->termin,
                'amount' => $request->amount,
                'due_date' => $request->due_date,
                'status' => 'unpaid',
                'description' => $request->termin, 
            ]);

            return response()->json(['message' => 'Invoice berhasil dibuat', 'data' => $invoice], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal membuat invoice: ' . $e->getMessage()], 500);
        }
    }

    public function uploadPaymentProof(Request $request, $id)
    {
        $request->validate(['proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120']); 
        
        $invoice = Invoice::findOrFail($id);
        
        if ($request->hasFile('proof')) {
            $path = $request->file('proof')->store('invoices/proofs', 'public');
            
            $invoice->update([
                'payment_proof_path' => $path, 
                'status' => 'waiting_verification'
            ]);

            return response()->json(['message' => 'Bukti bayar diupload']);
        }

        return response()->json(['message' => 'File tidak ditemukan'], 422);
    }

    public function verifyPayment($id)
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->update([
            'status' => 'paid', 
            'paid_at' => now()
        ]);
        return response()->json(['message' => 'Pembayaran diverifikasi']);
    }

    // --- BAST SECTION (PERBAIKAN DISINI) ---

    public function indexBast($projectId)
    {
        // FIX: Ubah 'project_basts' menjadi 'basts'
        $basts = DB::table('basts')->where('project_id', $projectId)->get();
        
        $data = $basts->map(function($bast) {
            $bast->file_url = asset('storage/' . $bast->file_path);
            return $bast;
        });

        return response()->json(['data' => $data]);
    }

    public function storeBast(Request $request, $projectId)
    {
        $request->validate([
            'no_surat' => 'required|string',
            'date' => 'required|date',
            'file' => 'required|file|mimes:pdf,jpg,png|max:10240',
        ]);

        try {
            $path = $request->file('file')->store('basts/' . $projectId, 'public');

            // FIX: Ubah 'project_basts' menjadi 'basts'
            DB::table('basts')->insert([
                'project_id' => $projectId,
                'no_surat' => $request->no_surat,
                'date' => $request->date,
                'file_path' => $path,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['message' => 'BAST berhasil diupload'], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal upload BAST: ' . $e->getMessage()], 500);
        }
    }
}