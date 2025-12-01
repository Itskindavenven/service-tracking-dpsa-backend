<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesignRevision extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $fillable = [
        'design_id',
        'revision_number',
        'client_notes',  
        'file_path',     // hasil revisi studio
        
    ];

    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }
}
