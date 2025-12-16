<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectSetting extends Model
{
    use HasFactory;

    // Nama tabel (opsional jika sesuai standar, tapi biar aman kita definisikan)
    protected $table = 'project_settings';

    // Izinkan semua kolom diisi (mass assignment)
    protected $guarded = [];

    // Relasi ke Project (Opsional, tapi bagus untuk struktur)
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}