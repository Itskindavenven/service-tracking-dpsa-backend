<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('designs', function (Blueprint $table) {
            // Hapus kolom lama yang menyebabkan error
            if (Schema::hasColumn('designs', 'initial_file_path')) {
                $table->dropColumn('initial_file_path');
            }
            
            // Hapus juga kolom lain yang mungkin tidak terpakai jika ada
            if (Schema::hasColumn('designs', 'revised_file_path')) {
                $table->dropColumn('revised_file_path');
            }
            
            // Pastikan kolom file_path ada (Controller pakai ini)
            if (!Schema::hasColumn('designs', 'file_path')) {
                $table->string('file_path')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Opsional: Kembalikan kolom jika rollback
        Schema::table('designs', function (Blueprint $table) {
            $table->string('initial_file_path')->nullable();
        });
    }
};