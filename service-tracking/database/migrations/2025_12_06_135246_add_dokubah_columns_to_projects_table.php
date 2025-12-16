<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
        {
            // CARA LEBIH AMAN: Cek dulu sebelum menyentuh tabel
            if (Schema::hasColumn('project_items', 'divisi')) {
                return; // Jika kolom sudah ada, BERHENTI (jangan lakukan apa-apa)
            }

            // Jika belum ada, baru jalankan perintah buat kolom
            Schema::table('project_items', function (Blueprint $table) {
                $table->string('divisi')->nullable()->after('status');
            });
        }
    public function down(): void
    {
        Schema::table('project_items', function (Blueprint $table) {
            // Cek juga saat rollback
            if (Schema::hasColumn('project_items', 'divisi')) {
                $table->dropColumn('divisi');
            }
        });
    }
};