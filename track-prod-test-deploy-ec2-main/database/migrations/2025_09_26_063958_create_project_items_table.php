<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Project;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('project_items', function (Blueprint $table) {
        $table->id();
        $table->foreignIdFor(Project::class)->constrained()->cascadeOnDelete();
        
        // Menambahkan kolom sesuai dengan struktur yang dibutuhkan
        $table->string('ruang')->nullable();           // Kolom untuk ruang
        $table->string('item');                        // Kolom untuk nama item
        $table->float('panjang', 8, 2)->nullable();    // Kolom untuk panjang
        $table->float('lebar', 8, 2)->nullable();      // Kolom untuk lebar
        $table->float('tinggi', 8, 2)->nullable();     // Kolom untuk tinggi
        $table->string('satuan')->nullable();          // Kolom untuk satuan (unit)
        $table->integer('harga')->nullable();          // Kolom untuk harga
        $table->string('foto')->nullable();            // Kolom untuk foto item
        $table->text('keterangan')->nullable();       // Kolom untuk keterangan item
        
        // Status dari item (misalnya Cutting, Assembling, Finishing)
        $table->string('status')->nullable()->comment('Contoh: Cutting, Assembling, Finishing');
        
        $table->timestamps(); // Kolom untuk timestamps (created_at, updated_at)
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_items');
    }
};
