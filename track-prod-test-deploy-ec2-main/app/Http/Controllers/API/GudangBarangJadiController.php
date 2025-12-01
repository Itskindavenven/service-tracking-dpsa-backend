<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ProjectItem;
use Illuminate\Http\Request;

class GudangBarangJadiController extends Controller
{
    /**
     * Update jumlah barang yang sudah selesai produksi dan masuk ke Gudang Barang Jadi.
     */
    public function updateBarangMasukGudang(Request $request, ProjectItem $item)
    {
        // Validasi input jumlah barang yang sudah selesai diproduksi
        $request->validate([
            'barang_masuk_gudang' => 'required|integer|min:0|max:' . $item->jumlah, // Pastikan tidak melebihi jumlah yang dipesan
        ]);

        // Update jumlah barang yang sudah selesai diproduksi dan masuk ke gudang barang jadi
        $item->update([
            'barang_masuk_gudang' => $request->barang_masuk_gudang,
        ]);

        return response()->json([
            'message' => 'Jumlah barang selesai produksi dan masuk gudang berhasil diupdate.',
            'data' => $item,
        ]);
    }
}
