<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Project;

return new class extends Migration
{
    public function up(): void
    {
        // Hapus tabel lama agar bersih
        Schema::dropIfExists('quotations');

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Project::class)->constrained()->cascadeOnDelete();
            
            // KOLOM BARU YANG SEBELUMNYA HILANG
            $table->string('sph_number')->nullable(); 
            
            $table->string('file_path')->nullable();
            $table->decimal('amount', 15, 2)->nullable();
            
            // Tambahkan status 'draft' dan 'revision_required'
            $table->enum('status', ['draft', 'sent', 'approved', 'rejected', 'revision_required'])->default('draft');
            
            $table->text('client_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};