<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('designs', function (Blueprint $table) {
            // Ubah kolom status menjadi string biasa dengan panjang cukup (misal 50)
            // atau pastikan default-nya 'pending'
            $table->string('status', 50)->default('pending')->change();
        });
    }

    public function down(): void
    {
        // Kembalikan jika perlu (opsional)
    }
};