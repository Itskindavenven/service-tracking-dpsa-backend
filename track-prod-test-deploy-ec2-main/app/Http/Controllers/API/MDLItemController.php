<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\MDLItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\MDLImport;

class MDLItemController extends Controller
{
    // AMBIL DATA
    public function index()
    {
        // Mengembalikan semua data urut terbaru
        return response()->json(MDLItem::latest()->get());
    }

    // SIMPAN SATU (Manual)
    public function store(Request $request)
    {
        // Validasi input lowercase
        $request->validate([
            'ruang'     => 'required|string',
            'item'      => 'required|string',
            'harga'     => 'nullable|numeric',
        ]);

        // Mapping ke Kolom Database (Huruf Besar)
        $mdl = MDLItem::create([
            'Ruang'      => $request->ruang,
            'Item'       => $request->item,
            'Panjang'    => $request->panjang ?? 0,
            'Lebar'      => $request->lebar ?? 0,
            'Tinggi'     => $request->tinggi ?? 0,
            'Satuan'     => $request->satuan ?? '-',
            'Harga'      => $request->harga ?? 0,
            'Keterangan' => $request->keterangan ?? '-',
            'type'       => 'mdl', // Default value
            'Foto'       => null,
        ]);

        return response()->json([
            'message' => 'MDL item created successfully',
            'data' => $mdl
        ], 201);
    }

    // SIMPAN BANYAK (BULK DARI EXCEL)
    public function bulkStore(Request $request)
    {
        // 1. Validasi Input (Pastikan keys sesuai dengan yang dikirim React)
        $request->validate([
            'items' => 'required|array',
            'items.*.ruang' => 'required', // Boleh string atau numeric
            'items.*.item'  => 'required',
        ]);

        try {
            DB::beginTransaction();
            
            foreach ($request->items as $item) {
                MDLItem::create([
                    // KIRI (Database Huruf Besar) => KANAN (Input React Huruf Kecil)
                    'Ruang'      => $item['ruang'],
                    'Item'       => $item['item'],
                    'Panjang'    => $item['panjang'] ?? 0,
                    'Lebar'      => $item['lebar'] ?? 0,
                    'Tinggi'     => $item['tinggi'] ?? 0,
                    'Satuan'     => $item['satuan'] ?? '-',
                    'Harga'      => $item['harga'] ?? 0,
                    'Keterangan' => $item['keterangan'] ?? '-',
                    
                    // Kolom Wajib Lainnya
                    'type'       => 'mdl', 
                    'Foto'       => null, 
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Berhasil menyimpan ' . count($request->items) . ' item MDL.',
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            // Tampilkan error asli untuk debugging
            return response()->json([
                'message' => 'Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    // UPLOAD FOTO
    public function uploadPhoto(Request $request, $id)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpg,png,jpeg|max:4096'
        ]);

        $item = MDLItem::findOrFail($id);

        if ($item->Foto && Storage::disk('public')->exists($item->Foto)) {
            Storage::disk('public')->delete($item->Foto);
        }

        $path = $request->file('foto')->store('mdl', 'public');

        // Pastikan update ke kolom 'Foto' (Huruf Besar)
        $item->Foto = $path;
        $item->save();

        return response()->json([
            'message' => 'Foto berhasil diupload',
            'foto_url' => asset('storage/'.$path),
            'data' => $item
        ]);
    }

    // Import Excel (Legacy/Opsional)
    public function importExcel(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls']);
        Excel::import(new MDLImport, $request->file('file'));
        return response()->json(['message' => 'Import success'], 200);
    }
}