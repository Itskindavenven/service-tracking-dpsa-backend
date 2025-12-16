<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cek dulu, kalau belum ada baru buat
        if (!Schema::hasTable('basts')) {
            Schema::create('basts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
                $table->string('no_surat');
                $table->date('date');
                $table->string('file_path'); // Lokasi file PDF
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('basts');
    }
};