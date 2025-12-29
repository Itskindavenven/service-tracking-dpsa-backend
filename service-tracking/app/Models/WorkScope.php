<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkScope extends Model
{
    use HasFactory;

    protected $fillable = [
        'module',
        'name',
        'description',
        'order_index',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order_index' => 'integer'
    ];

    /**
     * Get project work scopes using this template
     */
    public function projectWorkScopes()
    {
        return $this->hasMany(ProjectWorkScope::class);
    }

    /**
     * Scope: Only active work scopes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Filter by module
     */
    public function scopeModule($query, $module)
    {
        return $query->where('module', $module);
    }

    /**
     * Scope: Ordered by order_index
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order_index');
    }
}
