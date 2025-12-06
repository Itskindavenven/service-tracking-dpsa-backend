<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'client_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function marketingProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'marketing_id');
    }

    public function studioDesigns(): HasMany
    {
        return $this->hasMany(Design::class, 'studio_id');
    }

    public function financeInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'finance_id');
    }

    public function ppicDeliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'ppic_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
