<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_items', function (Blueprint $table) {
            // Cek Kolom Divisi
            if (!Schema::hasColumn('project_items', 'divisi')) {
                $table->string('divisi')->nullable()->after('status');
            }
            
            // Cek Kolom Material Status
            if (!Schema::hasColumn('project_items', 'material_status')) {
                $table->string('material_status')->default('waiting')->after('divisi');
            }
            
            // Cek Kolom Tanggal Material
            if (!Schema::hasColumn('project_items', 'material_date')) {
                $table->date('material_date')->nullable()->after('material_status');
            }
            
            // Cek Kolom PIC Material
            if (!Schema::hasColumn('project_items', 'material_pic')) {
                $table->string('material_pic')->nullable()->after('material_date');
            }
        });
    }

    public function down(): void
    {
        // Tidak perlu drop saat down untuk safety di development
    }
};