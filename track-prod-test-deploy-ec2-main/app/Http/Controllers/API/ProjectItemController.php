<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProjectItemController extends Controller
{
    /**
     * Menampilkan semua item milik sebuah proyek.
     */
    public function index(Request $request, $projectId)
    {
        try {
            // Pastikan ID valid
            $id = ($projectId instanceof Project) ? $projectId->id : $projectId;

            // Ambil data
            $items = ProjectItem::where('project_id', $id)->latest()->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Data fetched successfully',
                'data' => $items
            ], 200);

        } catch (\Exception $e) {
            Log::error('Fetch Items Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Simpan Banyak Item (Bulk Import Excel)
     */
    public function bulkStore(Request $request, $projectId)
    {
        // 1. Ambil ID Proyek
        $id = ($projectId instanceof Project) ? $projectId->id : $projectId;
        
        // 2. Cek apakah proyek ada
        $project = Project::find($id);
        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found'
            ], 404);
        }

        // 3. Validasi Input
        $validator = \Validator::make($request->all(), [
            'items' => 'required|array',
            'items.*.item' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            foreach ($request->items as $row) {
                $project->items()->create([
                    'ruang'      => $row['ruang'] ?? 'Umum',
                    'item'       => $row['item'],
                    'panjang'    => isset($row['p']) ? (float) $row['p'] : 0,
                    'lebar'      => isset($row['l']) ? (float) $row['l'] : 0,
                    'tinggi'     => isset($row['t']) ? (float) $row['t'] : 0,
                    'satuan'     => $row['sat'] ?? 'Unit',
                    'harga'      => 0, 
                    'keterangan' => $row['keterangan'] ?? '-',
                    'status'     => 'Menunggu PPIC', // Status awal
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil menambahkan ' . count($request->items) . ' item furniture.',
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk Store Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan: ' . $e->getMessage()
            ], 500);
        }
    }
    public function update(Request $request, $id)
    {
        // Kita terima ID biasa, lalu cari manual agar lebih aman
        $projectItem = ProjectItem::findOrFail($id);

        $request->validate([
            'progress' => 'sometimes|integer|min:0|max:100',
            'status'   => 'sometimes|string'
        ]);

        $data = $request->only(['progress', 'status']);

        // Logika Otomatis Status
        if ($request->has('progress')) {
            $progress = (int) $request->progress;
            
            if ($progress == 100) {
                $data['status'] = 'production_done';
            } elseif ($progress > 0) {
                $data['status'] = 'production_process';
            } else {
                $data['status'] = 'production_pending';
            }
        }

        $projectItem->update($data);

        return response()->json([
            'message' => 'Progress berhasil diupdate', 
            'data' => $projectItem
        ]);
    }

    public function destroy($id)
    {
        try {
            $item = ProjectItem::findOrFail($id);
            $item->delete();
            return response()->json(['success' => true, 'message' => 'Item dihapus']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal menghapus item'], 500);
        }
    }
}