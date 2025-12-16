<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_items', function (Blueprint $table) {
            // Jumlah barang yang sudah dikonfirmasi diterima oleh Gudang
            $table->integer('stok_gudang')->default(0); 
            
            // Jumlah barang yang sudah dikeluarkan/dikirim
            $table->integer('barang_keluar')->default(0); 
            
            // Status khusus gudang per item
            $table->enum('status_gudang', ['waiting_production', 'in_stock', 'shipped', 'partial'])->default('waiting_production');
        });
    }

    public function down(): void
    {
        Schema::table('project_items', function (Blueprint $table) {
            $table->dropColumn(['stok_gudang', 'barang_keluar', 'status_gudang']);
        });
    }
};