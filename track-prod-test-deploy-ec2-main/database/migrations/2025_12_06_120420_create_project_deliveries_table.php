<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hapus tabel lama jika ada (opsional, hati-hati jika data production)
        Schema::dropIfExists('deliveries'); 
        
        Schema::create('project_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
            
            // Urutan Pengiriman (Pengiriman 1, 2, dst)
            $table->integer('delivery_order'); 
            
            $table->string('plat_truck')->nullable();
            $table->string('status')->default('pending'); // pending, process, done
            
            // Path Dokumen (Bisa null di awal)
            $table->string('surat_jalan_path')->nullable();
            $table->string('file_surat_jalan_name')->nullable(); // Nama file asli
            
            $table->string('serah_terima_path')->nullable();
            $table->string('file_serah_terima_name')->nullable(); // Nama file asli
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_deliveries');
    }
};