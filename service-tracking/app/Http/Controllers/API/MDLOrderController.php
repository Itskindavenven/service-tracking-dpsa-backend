<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Project;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Spatie\Permission\Models\Role;

class MDLOrderController extends Controller
{
    private function getClientId(Request $request)
    {
        return optional($request->user())->client_id;
    }

    public function checkout(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['error' => 'User tidak terautentik'], 401);
        }

        $userId = $user->id;
        $clientId = $this->getClientId($request);

        if (!$clientId) {
            return response()->json(['error' => 'Client ID tidak ditemukan'], 400);
        }

        // Ambil cart user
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

        // Resolusi 1: Menggunakan single quote (standar)
        $namaRuang = $request->ruangan ?? $cart->first()->ruang ?? 'MDL';

        // Hitung total
        $totalItems = $cart->sum('qty');
        $totalPrice = $cart->sum(fn($x) => $x->qty * $x->harga);

        DB::beginTransaction();

        try {
            // 1. Buat project MDL
            $projectId = DB::table('projects')->insertGetId([
                'name'        => $namaRuang,
                'description' => "Pesanan MDL ($totalItems item)",
                'client_id'   => $clientId,
                'status'      => 'Pending',
                'order_type'  => 'mdl',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // Resolusi 2: Gunakan $generatedName karena dipakai di return response di bawah
            $generatedName = $namaRuang . '-CL' . $clientId . '-PR' . $projectId;

            DB::table('projects')->where('id', $projectId)->update([
                'name'       => $generatedName,
                'updated_at' => now()
            ]);

            // 3. Insert item ke project_items
            foreach ($cart as $row) {
                // Resolusi 3: Menggunakan logic dari Incoming (waiting & DPSA) agar workflow berjalan
                DB::table('project_items')->insert([
                    'project_id'      => $projectId,
                    'ruang'           => $row->ruang,
                    'item'            => $row->item,
                    'panjang'         => $row->panjang,
                    'lebar'           => $row->lebar,
                    'tinggi'          => $row->tinggi,
                    'satuan'          => $row->satuan,
                    'harga'           => $row->harga,
                    'foto'            => $row->foto,
                    'keterangan'      => "Qty: " . $row->qty,
                    'material_status' => 'waiting', // Set default waiting
                    'divisi'          => 'DPSA',    // Set default DPSA
                    'status'          => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }

            // 4. Kosongkan cart
            DB::table('carts')
                ->where('user_id', $userId)
                ->where('client_id', $clientId)
                ->delete();

            DB::commit();

            // Ambil project Eloquent untuk dikirim ke notifikasi
            $project = Project::find($projectId);

            // 5. KIRIM NOTIFIKASI KE MARKETING
            // Role Marketing wajib ada di guard web
            $marketingRole = Role::findByName('Marketing', 'web');
            $marketingUsers = $marketingRole->users;

            foreach ($marketingUsers as $marketing) {
                $marketing->notify(new NewOrderNotification($project));
            }

            return response()->json([
                'message'      => 'Pesanan MDL berhasil dibuat',
                'project_id'   => $projectId,
                'project_name' => $generatedName,
                'total_items'  => $totalItems,
                'total_price'  => $totalPrice,
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error("MDL Checkout Error: " . $e->getMessage(), [
                'user'   => $userId,
                'client' => $clientId,
                'file'   => $e->getFile(),
                'line'   => $e->getLine()
            ]);

            return response()->json([
                'error'  => 'Gagal membuat pesanan',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }

    // Resolusi 4: Mempertahankan method-method tambahan dari HEAD
    public function confirm(Request $request, $projectId)
    {
        $project = Project::findOrFail($projectId);

        if ($project->status !== 'mdl_waiting_marketing') {
            return response()->json(['error' => 'Status project tidak valid untuk konfirmasi'], 400);
        }

        $project->status = 'mdl_waiting_sph';
        $project->marketing_id = $request->user()->id;
        $project->save();

        return response()->json(['message' => 'Pesanan dikonfirmasi, menunggu upload SPH dari client']);
    }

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

        $project->file   = $path;              
        $project->status = 'mdl_sph_uploaded';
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