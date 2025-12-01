<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MDLItem extends Model
{
    protected $table = 'mdl_items';

    protected $fillable = [
        'Ruang',
        'Item',
        'Panjang',
        'Lebar',
        'Tinggi',
        'Satuan',
        'Harga',
        'Keterangan',
        'Foto',
        'type'
    ];
}
