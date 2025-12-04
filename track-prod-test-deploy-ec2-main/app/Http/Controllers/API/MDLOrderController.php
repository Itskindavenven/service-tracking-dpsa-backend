<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Project;

class MDLOrderController extends Controller
{
    /**
     * Ambil client_id dari user login
     */
    private function getClientId(Request $request)
    {
        return $request->user()->client_id;
    }

    /**
     * POST /orders/mdl/checkout
     *
     * - Baca cart
     * - Buat project
     * - Insert project_items
     * - Kosongkan cart
     */
    public function checkout(Request $request)
    {
        $user   = $request->user();
        $userId = $user->id;
        $clientId = $this->getClientId($request);

        if (!$clientId) {
            return response()->json(['error' => 'Client tidak ditemukan'], 400);
        }

        // Ambil cart + detail MDL
        $cart = DB::table('carts')
            ->join('mdl_items', 'carts.mdl_id', '=', 'mdl_items.id')
            ->where('carts.user_id', $userId)
            ->where('carts.client_id', $clientId)
            ->select(
                'carts.*',
                'mdl_items.item',
                'mdl_items.ruang',
                'mdl_items.harga',
                'mdl_items.satuan',
                'mdl_items.panjang',
                'mdl_items.lebar',
                'mdl_items.tinggi',
                'mdl_items.foto'
            )
            ->get();

        if ($cart->isEmpty()) {
            return response()->json(['error' => 'Keranjang kosong'], 400);
        }

        // Nama ruangan (boleh dikirim dari FE, kalau tidak ada pakai ruang item pertama)
        $namaRuang = $request->ruangan ?? $cart->first()->ruang ?? 'MDL';

        // Hitung total
        $totalItems = $cart->sum('qty');
        $totalPrice = $cart->sum(function ($row) {
            return $row->qty * $row->harga;
        });

        DB::beginTransaction();

        try {
            // 1. buat project dengan nama sementara
            $projectId = DB::table('projects')->insertGetId([
                'name'        => $namaRuang,
                'description' => 'Pesanan MDL (' . $totalItems . ' item)',
                'client_id'   => $clientId,
                'status'      => 'mdl_waiting_marketing', // status awal
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // 2. generate nama unik: Lobby-CL1-PR21
            $projectName = $namaRuang . '-CL' . $clientId . '-PR' . $projectId;

            DB::table('projects')->where('id', $projectId)->update([
                'name'       => $projectName,
                'updated_at' => now(),
            ]);

            // 3. insert ke project_items
            foreach ($cart as $row) {
                DB::table('project_items')->insert([
                    'project_id'     => $projectId,
                    'ruang'          => $row->ruang,
                    'item'           => $row->item,
                    'panjang'        => $row->panjang,
                    'lebar'          => $row->lebar,
                    'tinggi'         => $row->tinggi,
                    'satuan'         => $row->satuan,
                    'harga'          => $row->harga,
                    'foto'           => $row->foto,
                    'keterangan'     => 'Qty: ' . $row->qty, // karena tdk ada kolom qty
                    'material_status'=> null,
                    'divisi'         => null,
                    'status'         => null,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
            }

            // 4. kosongkan cart
            DB::table('carts')
                ->where('user_id', $userId)
                ->where('client_id', $clientId)
                ->delete();

            DB::commit();

            return response()->json([
                'message'      => 'Pesanan MDL berhasil dibuat',
                'project_id'   => $projectId,
                'project_name' => $projectName,
                'total_items'  => $totalItems,
                'total_price'  => $totalPrice,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'error'   => 'Gagal membuat pesanan',
                'detail'  => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /orders/mdl/{project}/confirm
     * (Untuk Marketing)
     * Ubah status dari mdl_waiting_marketing → mdl_waiting_sph
     */
    public function confirm(Request $request, $projectId)
    {
        // optional: cek role marketing di middleware route
        $project = Project::findOrFail($projectId);

        if ($project->status !== 'mdl_waiting_marketing') {
            return response()->json(['error' => 'Status project tidak valid untuk konfirmasi'], 400);
        }

        $project->status = 'mdl_waiting_sph';
        $project->marketing_id = $request->user()->id; // marketing yang konfirmasi
        $project->save();

        return response()->json(['message' => 'Pesanan dikonfirmasi, menunggu upload SPH dari client']);
    }

    /**
     * POST /orders/mdl/{project}/upload-sph
     * (Untuk Client)
     * Client upload file SPH → simpan di projects.file
     */
    public function uploadSPH(Request $request, $projectId)
    {
        $request->validate([
            'sph' => 'required|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ]);

        $project = Project::findOrFail($projectId);

        if (!in_array($project->status, ['mdl_waiting_sph', 'mdl_sph_uploaded'])) {
            return response()->json(['error' => 'Project belum pada tahap upload SPH'], 400);
        }

        // simpan ke storage/app/public/sph
        $path = $request->file('sph')->store('sph', 'public');

        $project->file   = $path;              // kolom file di tabel projects
        $project->status = 'mdl_sph_uploaded'; // status baru
        $project->save();

        return response()->json([
            'message' => 'SPH berhasil diupload',
            'file'    => $path,
        ]);
    }

    /**
     * GET /orders/mdl/client
     * (Untuk Client) – list project MDL miliknya
     */
    public function clientOrders(Request $request)
    {
        $clientId = $this->getClientId($request);

        $projects = Project::where('client_id', $clientId)
            ->whereIn('status', [
                'mdl_waiting_marketing',
                'mdl_waiting_sph',
                'mdl_sph_uploaded',
            ])
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $projects]);
    }
}
