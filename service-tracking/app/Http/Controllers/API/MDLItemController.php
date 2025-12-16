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
    // PENTING: JANGAN GUNAKAN TRAIT 'RecalculateProjectProgress' DI SINI!
    // MDLItem adalah data master, tidak punya progress project.

    // AMBIL DATA
    public function index()
    {
        // Kembalikan data dalam format JSON standar
        // Menggunakan latest() agar data terbaru muncul di atas
        return response()->json(MDLItem::latest()->get());
    }

    // SIMPAN SATU (Manual)
    public function store(Request $request)
    {
        $request->validate([
            'ruang'     => 'required|string',
            'item'      => 'required|string',
            'harga'     => 'nullable|numeric',
        ]);

        $mdl = MDLItem::create([
            'Ruang'      => $request->ruang,
            'Item'       => $request->item,
            'Panjang'    => $request->panjang ?? 0,
            'Lebar'      => $request->lebar ?? 0,
            'Tinggi'     => $request->tinggi ?? 0,
            'Satuan'     => $request->satuan ?? '-',
            'Harga'      => $request->harga ?? 0,
            'Keterangan' => $request->keterangan ?? '-',
            'type'       => 'mdl', 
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
        $request->validate([
            'items' => 'required|array',
            'items.*.ruang' => 'required',
            'items.*.item'  => 'required',
        ]);

        try {
            DB::beginTransaction();
            
            foreach ($request->items as $item) {
                MDLItem::create([
                    'Ruang'      => $item['ruang'],
                    'Item'       => $item['item'],
                    'Panjang'    => $item['panjang'] ?? 0,
                    'Lebar'      => $item['lebar'] ?? 0,
                    'Tinggi'     => $item['tinggi'] ?? 0,
                    'Satuan'     => $item['satuan'] ?? '-',
                    'Harga'      => $item['harga'] ?? 0,
                    'Keterangan' => $item['keterangan'] ?? '-',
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

        $item->Foto = $path;
        $item->save();

        return response()->json([
            'message' => 'Foto berhasil diupload',
            'foto_url' => asset('storage/'.$path),
            'data' => $item
        ]);
    }
}