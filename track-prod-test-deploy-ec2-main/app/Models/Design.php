<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Design extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $fillable = [
        'project_id',
        'studio_id',
        'initial_file_path',
        'final_file_path',
        'status',          // pending_review, revision_required, approved
        'approved_at',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(User::class, 'studio_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(DesignRevision::class);
    }
}
