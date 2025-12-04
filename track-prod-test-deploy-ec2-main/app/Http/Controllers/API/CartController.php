<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    /**
     * Ambil client_id langsung dari users table
     */
    private function getClientId(Request $request)
    {
        return $request->user()->client_id;
    }

    /**
     * GET /cart
     * Ambil isi keranjang untuk user + client
     */
    public function index(Request $request)
    {
        $userId   = $request->user()->id;
        $clientId = $this->getClientId($request);

        $cartItems = DB::table('carts')
            ->join('mdl_items', 'carts.mdl_id', '=', 'mdl_items.id')
            ->where('carts.user_id', $userId)
            ->where('carts.client_id', $clientId)
            ->select(
                'carts.id as cart_id',
                'carts.qty',
                'mdl_items.id as product_id',
                'mdl_items.item as item_name',
                'mdl_items.harga',
                'mdl_items.foto',
                'mdl_items.ruang',
                'mdl_items.satuan'
            )
            ->get();

        $formattedData = $cartItems->map(function ($item) {
            return [
                'id'         => $item->cart_id,
                'product_id' => $item->product_id,
                'item'       => $item->item_name,
                'harga'      => $item->harga,
                'ruang'      => $item->ruang,
                'qty'        => $item->qty,
                'image'      => $item->foto
                    ? (str_starts_with($item->foto, 'http')
                        ? $item->foto
                        : url('storage/' . $item->foto))
                    : null,
            ];
        });

        return response()->json(['data' => $formattedData]);
    }

    /**
     * POST /cart
     * Tambah item ke keranjang
     */
    public function add(Request $request)
    {
        $request->validate([
            'mdl_id' => 'required|exists:mdl_items,id',
            'qty'    => 'required|integer|min:1',
        ]);

        $userId   = $request->user()->id;
        $clientId = $this->getClientId($request);

        if (!$clientId) {
            return response()->json([
                'message' => 'Client tidak ditemukan untuk user ini',
            ], 400);
        }

        $existing = DB::table('carts')
            ->where('user_id', $userId)
            ->where('client_id', $clientId)
            ->where('mdl_id', $request->mdl_id)
            ->first();

        if ($existing) {
            DB::table('carts')
                ->where('id', $existing->id)
                ->increment('qty', $request->qty);
        } else {
            DB::table('carts')->insert([
                'user_id'    => $userId,
                'client_id'  => $clientId,
                'mdl_id'     => $request->mdl_id,
                'qty'        => $request->qty,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json(['message' => 'Berhasil ditambahkan']);
    }

    /**
     * PATCH /cart/items/{id}
     * Ubah qty
     */
    public function updateQty(Request $request, $id)
    {
        $request->validate(['qty' => 'required|integer|min:1']);

        DB::table('carts')
            ->where('id', $id)
            ->update(['qty' => $request->qty]);

        return response()->json(['message' => 'Qty updated']);
    }

    /**
     * DELETE /cart/items/{id}
     * Hapus 1 item
     */
    public function remove($id)
    {
        DB::table('carts')->where('id', $id)->delete();

        return response()->json(['message' => 'Item removed']);
    }

    /**
     * DELETE /cart/clear
     * Kosongkan keranjang utk user + client
     */
    public function clear(Request $request)
    {
        $userId   = $request->user()->id;
        $clientId = $this->getClientId($request);

        DB::table('carts')
            ->where('user_id', $userId)
            ->where('client_id', $clientId)
            ->delete();

        return response()->json(['message' => 'Cart cleared']);
    }
}
