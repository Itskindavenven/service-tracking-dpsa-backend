<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\ProjectDelivery; 

class ProjectDeliveryController extends Controller
{
    // Ambil list
    public function index($projectId)
    {
        $deliveries = ProjectDelivery::where('project_id', $projectId)
            ->orderBy('delivery_order', 'asc')
            ->get();
            
        // Transform url
        $deliveries->transform(function($item){
            $item->surat_jalan_url = $item->surat_jalan_path 
                ? asset('storage/' . $item->surat_jalan_path) : null;
            $item->serah_terima_url = $item->serah_terima_path 
                ? asset('storage/' . $item->serah_terima_path) : null;
            return $item;
        });

        return response()->json(['data' => $deliveries]);
    }

    // Sync Data Teks (Jumlah & Plat Nomor)
    public function sync(Request $request, $projectId)
    {
        $request->validate([
            'jumlah_delivery' => 'required|integer|min:1|max:5',
            'items' => 'array',
        ]);

        DB::beginTransaction();
        try {
            $currentCount = $request->jumlah_delivery;
            $itemsData = $request->items ?? [];

            // Hapus yang berlebih
            ProjectDelivery::where('project_id', $projectId)
                ->where('delivery_order', '>', $currentCount)
                ->delete();

            $savedData = [];

            for ($i = 1; $i <= $currentCount; $i++) {
                $input = collect($itemsData)->firstWhere('delivery_order', $i);
                
                // Cek status otomatis
                $status = 'pending';
                if ($input['plat_truck'] ?? false) $status = 'process';
                // (Status 'done' nanti diupdate saat upload serah terima)

                $delivery = ProjectDelivery::updateOrCreate(
                    ['project_id' => $projectId, 'delivery_order' => $i],
                    [
                        'plat_truck' => $input['plat_truck'] ?? null,
                        // Kita tidak override status jika sudah 'done'
                        // 'status' => $status 
                    ]
                );
                
                // Tambahkan URL untuk response
                $delivery->surat_jalan_url = $delivery->surat_jalan_path ? asset('storage/' . $delivery->surat_jalan_path) : null;
                $delivery->serah_terima_url = $delivery->serah_terima_path ? asset('storage/' . $delivery->serah_terima_path) : null;
                
                $savedData[] = $delivery;
            }

            DB::commit();
            return response()->json(['message' => 'Data pengiriman disimpan', 'data' => $savedData]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal simpan: ' . $e->getMessage()], 500);
        }
    }

    // Upload Surat Jalan
    public function uploadSuratJalan(Request $request, $id)
    {
        $request->validate(['file' => 'required|file|mimes:jpg,pdf,png|max:5120']);
        
        $delivery = ProjectDelivery::findOrFail($id);
        
        // Hapus file lama
        if ($delivery->surat_jalan_path) Storage::disk('public')->delete($delivery->surat_jalan_path);

        $path = $request->file('file')->store('deliveries/surat-jalan', 'public');
        
        $delivery->update([
            'surat_jalan_path' => $path,
            'file_surat_jalan_name' => $request->file('file')->getClientOriginalName(),
            'status' => 'process' // Jika upload surat jalan, status jadi process (sedang dikirim)
        ]);

        return response()->json([
            'message' => 'Surat Jalan diupload', 
            'url' => asset('storage/' . $path)
        ]);
    }

    // Upload Serah Terima
    public function uploadSerahTerima(Request $request, $id)
    {
        $request->validate(['file' => 'required|file|mimes:jpg,pdf,png|max:5120']);
        
        $delivery = ProjectDelivery::findOrFail($id);
        
        // Hapus file lama
        if ($delivery->serah_terima_path) Storage::disk('public')->delete($delivery->serah_terima_path);

        $path = $request->file('file')->store('deliveries/serah-terima', 'public');
        
        $delivery->update([
            'serah_terima_path' => $path,
            'file_serah_terima_name' => $request->file('file')->getClientOriginalName(),
            'status' => 'done' // Jika upload serah terima, status jadi done (selesai)
        ]);

        return response()->json([
            'message' => 'Bukti Serah Terima diupload', 
            'url' => asset('storage/' . $path)
        ]);
    }
}