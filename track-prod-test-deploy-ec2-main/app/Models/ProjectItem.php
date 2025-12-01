<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'mdl_item_id',   
        'ruang',
        'item',
        'panjang',
        'lebar',
        'tinggi',
        'satuan',
        'harga',
        'foto',
        'keterangan',
        'divisi',
        'dokubah_file',
        'dokubah_status',
        'material_status',
        'barang_masuk_gudang'
    ];

    // Relasi ke Project
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // Relasi optional ke MDLItem
    public function mdlItem(): BelongsTo
    {
        return $this->belongsTo(MDLItem::class, 'mdl_item_id');
    }
}
