<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\MDLItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\MDLImport;

class MDLItemController extends Controller
{
    public function index()
    {
        return MDLItem::all();
    }

    public function store(Request $request)
    {
        $request->validate([
            'ruang'     => 'required|string',
            'item'      => 'required|string',
            'panjang'   => 'nullable|numeric',
            'lebar'     => 'nullable|numeric',
            'tinggi'    => 'nullable|numeric',
            'satuan'    => 'nullable|string',
            'harga'     => 'nullable|integer',
            'keterangan'=> 'nullable|string',
            'foto'      => 'nullable|file|mimes:jpg,png,jpeg|max:2048'
        ]);

        $data = $request->all();

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('mdl', 'public');
        }

        $mdl = MDLItem::create($data);

        return response()->json([
            'message' => 'MDL item created successfully',
            'data' => $mdl
        ], 201);
    }


    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls'
        ]);

        Excel::import(new MDLImport, $request->file('file'));

        return response()->json([
            'message' => 'MDL items imported successfully'
        ], 200);
    }

    public function uploadPhoto(Request $request, $id)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpg,png,jpeg|max:4096'
        ]);

        $item = MDLItem::findOrFail($id);

        $path = $request->file('foto')->store('mdl', 'public');

        $item->foto = $path;
        $item->save();

        return response()->json([
            'message' => 'Foto berhasil diupload',
            'foto_url' => asset('storage/'.$path),
            'data' => $item
        ]);
    }

}
