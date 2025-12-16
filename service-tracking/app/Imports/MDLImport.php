<?php

namespace App\Imports;

use App\Models\MDLItem;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class MDLImport implements ToModel, WithHeadingRow
{
    // HEADER ADA DI BARIS 4 !!!
    public function headingRow(): int
    {
        return 4;
    }

    public function model(array $row)
    {
        // Simpan foto embedded
        $fotoPath = null;

        if (isset($row['foto_produk']) && $row['foto_produk'] instanceof MemoryDrawing) {

            ob_start();
            call_user_func($row['foto_produk']->getRenderingFunction(), $row['foto_produk']->getImageResource());
            $imageContents = ob_get_contents();
            ob_end_clean();

            $extension = $row['foto_produk']->getMimeType() == 'image/png' ? 'png' : 'jpg';

            $fileName = 'mdl/' . uniqid() . '.' . $extension;
            Storage::disk('public')->put($fileName, $imageContents);

            $fotoPath = $fileName;
        }

        return new MDLItem([
            'ruang'      => $row['ruang'] ?? null,
            'item'       => $row['item_perabot'] ?? null,
            'panjang'    => $row['panjang'] ?? null,
            'lebar'      => $row['lebar'] ?? null,
            'tinggi'     => $row['tinggi'] ?? null,
            'satuan'     => $row['satuan'] ?? null,
            'harga'      => $row['harga'] ?? null,
            'keterangan' => $row['keterangan'] ?? null,
            'foto'       => $fotoPath,
        ]);
    }
}
