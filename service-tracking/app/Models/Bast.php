<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bast extends Model
{
    use HasFactory;
    protected $table = 'basts';
    protected $guarded = [];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
    
    // Accessor untuk URL file
    protected $appends = ['file_url'];
    
    public function getFileUrlAttribute()
    {
        return asset('storage/' . $this->file_path);
    }
}