<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ProjectItem;
use Illuminate\Http\Request;

class GudangBarangJadiController extends Controller
{
    // Ambil list barang jadi berdasarkan Project ID
    public function index($projectId)
    {
        // Ambil item yang progress produksinya sudah ada (misal > 0 atau status produksi mulai)
        $items = ProjectItem::where('project_id', $projectId)
            ->get()
            ->map(function($item) {
                // Hitung estimasi barang yang SEHARUSNYA masuk berdasarkan progress produksi
                // Asumsi: Jika progress 100%, maka seluruh jumlah barang (quantity) siap masuk
                $item->estimasi_siap = ($item->progress >= 100) ? $item->jumlah : 0;
                return $item;
            });

        return response()->json(['data' => $items]);
    }

    // Aksi 1: Terima Barang dari Produksi (Masuk Stok)
    public function terimaBarang(Request $request, $id)
    {
        $item = ProjectItem::findOrFail($id);
        
        // Logika: Barang masuk gudang = Total jumlah item (jika produksi selesai)
        // Atau bisa input partial jika mau lebih kompleks. 
        // Di sini kita buat simpel: Terima semua yang sudah diproduksi.
        
        $item->update([
            'stok_gudang' => $item->jumlah, // Asumsi semua hasil produksi masuk
            'status_gudang' => 'in_stock'
        ]);

        return response()->json(['message' => 'Barang berhasil diterima di Gudang.', 'data' => $item]);
    }

    // Aksi 2: Barang Keluar (Dikirim)
    public function kirimBarang(Request $request, $id)
    {
        $request->validate([
            'jumlah_keluar' => 'required|integer|min:1'
        ]);

        $item = ProjectItem::findOrFail($id);
        
        // Cek stok cukup gak?
        if ($item->stok_gudang < $request->jumlah_keluar) {
            return response()->json(['message' => 'Stok di gudang tidak cukup!'], 400);
        }

        $sisaStok = $item->stok_gudang - $request->jumlah_keluar;
        $totalKeluar = $item->barang_keluar + $request->jumlah_keluar;
        
        $status = ($sisaStok == 0) ? 'shipped' : 'partial';

        $item->update([
            'stok_gudang' => $sisaStok,
            'barang_keluar' => $totalKeluar,
            'status_gudang' => $status
        ]);

        return response()->json(['message' => 'Stok berhasil dikurangi (Barang Keluar).', 'data' => $item]);
    }
}