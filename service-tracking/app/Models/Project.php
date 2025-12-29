<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'deadline' => 'date',
        'design_progress' => 'integer',
        'progress' => 'integer',
    ];

    // Relasi Utama
    public function client()
    {
        return $this->belongsTo(Client::class);
    }
    public function marketing()
    {
        return $this->belongsTo(User::class, 'marketing_id');
    }

    // Relasi Modul
    public function items()
    {
        return $this->hasMany(ProjectItem::class);
    }
    public function designs()
    {
        return $this->hasMany(Design::class);
    } // Pakai hasMany jika banyak desain

    // Relasi ke Tabel Quotation (Untuk SPH)
    public function quotation()
    {
        return $this->hasOne(Quotation::class);
    }

    // Relasi ke Tabel PPIC Dokubah (Asumsi nama modelnya PPICDokubah)
    // Jika belum ada modelnya, kita akan akali di Trait. Tapi sebaiknya ada.
    // public function dokubah() { return $this->hasOne(PPICDokubah::class); } 

    // Relasi SPK (Biasanya nempel di project atau tabel sendiri, di case ini nempel di project)
    // public function workOrder() { return $this->hasOne(WorkOrder::class); } 

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
    public function deliveries()
    {
        return $this->hasMany(Delivery::class);
    }
    public function settings()
    {
        return $this->hasMany(ProjectSetting::class);
    }

    // Messaging & Activity
    public function messages()
    {
        return $this->hasMany(ProjectMessage::class);
    }
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }
}