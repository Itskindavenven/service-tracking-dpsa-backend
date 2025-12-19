<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Project;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_items', function (Blueprint $table) {
            $table->id();
            // Relasi ke project
            $table->foreignIdFor(Project::class)->constrained()->cascadeOnDelete();

            $table->string('ruang')->nullable();
            $table->string('item');
            $table->float('panjang', 8, 2)->nullable();
            $table->float('lebar', 8, 2)->nullable();
            $table->float('tinggi', 8, 2)->nullable();
            $table->string('satuan')->nullable();
            $table->integer('harga')->nullable();
            $table->string('foto')->nullable();
            $table->text('keterangan')->nullable();
            $table->integer('jumlah')->default(1);
            $table->integer('progress')->default(0);
            $table->string('material_status')->nullable()->comment('Not Available, Available, Selesai');
            $table->string('status_text')->nullable()->comment('Production stage: Potong, Rakit, Finishing, dll');
            $table->string('status')->nullable()->comment('Contoh: Cutting, Assembling, Finishing');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_items');
    }
};