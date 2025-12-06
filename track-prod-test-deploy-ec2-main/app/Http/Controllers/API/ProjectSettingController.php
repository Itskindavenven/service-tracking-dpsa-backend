<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
// Pastikan Model dibuat: php artisan make:model ProjectSetting
use App\Models\ProjectSetting; 

class ProjectSettingController extends Controller
{
    // Ambil list setting berdasarkan Project ID
    public function index($projectId)
    {
        $settings = ProjectSetting::where('project_id', $projectId)
            ->orderBy('setting_order', 'asc')
            ->get();
            
        // Transform url foto
        $settings->transform(function($item){
            $item->photo_url = $item->photo_proof_path 
                ? asset('storage/' . $item->photo_proof_path) 
                : null;
            return $item;
        });

        return response()->json(['data' => $settings]);
    }

    // Simpan / Sinkronisasi Setting (Bulk Update)
    public function sync(Request $request, $projectId)
    {
        $request->validate([
            'jumlah_setting' => 'required|integer|min:1|max:5',
            'items' => 'array', // Array data dari frontend
        ]);

        DB::beginTransaction();
        try {
            $currentCount = $request->jumlah_setting;
            $itemsData = $request->items ?? [];

            // 1. Hapus setting yang order-nya melebihi jumlah baru (misal dulunya 3, sekarang jadi 1)
            ProjectSetting::where('project_id', $projectId)
                ->where('setting_order', '>', $currentCount)
                ->delete();

            $savedData = [];

            // 2. Loop update atau create setting 1 sampai N
            for ($i = 1; $i <= $currentCount; $i++) {
                // Cari data inputan yang cocok dengan order ini (jika ada)
                $input = collect($itemsData)->firstWhere('setting_order', $i);

                $setting = ProjectSetting::updateOrCreate(
                    [
                        'project_id' => $projectId,
                        'setting_order' => $i
                    ],
                    [
                        'koor_tim' => $input['koor_tim'] ?? null,
                        'tanggal_mulai' => $input['tanggal_mulai'] ?? null,
                        'tanggal_selesai' => $input['tanggal_selesai'] ?? null,
                        'status' => $input['status'] ?? 'pending',
                    ]
                );
                $savedData[] = $setting;
            }

            DB::commit();
            return response()->json(['message' => 'Data instalasi berhasil disimpan', 'data' => $savedData]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal menyimpan: ' . $e->getMessage()], 500);
        }
    }

    // Upload Foto Bukti per Item Setting
    public function uploadPhoto(Request $request, $id)
    {
        $request->validate([
            'photo' => 'required|image|max:5120', // Max 5MB
        ]);

        $setting = ProjectSetting::findOrFail($id);

        if ($request->hasFile('photo')) {
            // Hapus foto lama jika ada
            if ($setting->photo_proof_path && Storage::disk('public')->exists($setting->photo_proof_path)) {
                Storage::disk('public')->delete($setting->photo_proof_path);
            }

            $path = $request->file('photo')->store('project-settings', 'public');
            $setting->update(['photo_proof_path' => $path]);

            return response()->json([
                'message' => 'Foto berhasil diupload', 
                'photo_url' => asset('storage/' . $path)
            ]);
        }

        return response()->json(['message' => 'File tidak valid'], 400);
    }
}