<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_items', function (Blueprint $table) {
            
            // 1. Cek & Buat kolom 'jumlah' jika belum ada (Fix Error 1054)
            if (!Schema::hasColumn('project_items', 'jumlah')) {
                // Kita taruh setelah ID atau biarkan default (di akhir)
                $table->integer('jumlah')->default(1);
            }

            // 2. Buat kolom 'progress'
            if (!Schema::hasColumn('project_items', 'progress')) {
                // Hapus 'after' agar aman, atau taruh setelah 'id'
                $table->integer('progress')->default(0);
            }
            
            // 3. Update panjang karakter kolom status
            if (Schema::hasColumn('project_items', 'status')) {
                $table->string('status', 50)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('project_items', function (Blueprint $table) {
            if (Schema::hasColumn('project_items', 'progress')) {
                $table->dropColumn('progress');
            }
            if (Schema::hasColumn('project_items', 'jumlah')) {
                $table->dropColumn('jumlah');
            }
        });
    }
};