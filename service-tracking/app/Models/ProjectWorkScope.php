<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectWorkScope extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'work_scope_id',
        'is_completed',
        'completed_at',
        'completed_by',
        'notes'
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'completed_at' => 'datetime'
    ];

    /**
     * Get the project that owns this work scope
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the work scope template
     */
    public function workScope()
    {
        return $this->belongsTo(WorkScope::class);
    }

    /**
     * Get the user who completed this task
     */
    public function completedByUser()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * Scope: Only completed tasks
     */
    public function scopeCompleted($query)
    {
        return $query->where('is_completed', true);
    }

    /**
     * Scope: Only incomplete tasks
     */
    public function scopeIncomplete($query)
    {
        return $query->where('is_completed', false);
    }

    /**
     * Scope: Filter by module through work scope relationship
     */
    public function scopeModule($query, $module)
    {
        return $query->whereHas('workScope', function ($q) use ($module) {
            $q->where('module', $module);
        });
    }
}
