<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MDLItem extends Model
{
    protected $table = 'mdl_items';

    protected $fillable = [
        'ruang',
        'item',
        'panjang',
        'lebar',
        'tinggi',
        'satuan',
        'harga',
        'keterangan',
        'foto'
    ];
}
