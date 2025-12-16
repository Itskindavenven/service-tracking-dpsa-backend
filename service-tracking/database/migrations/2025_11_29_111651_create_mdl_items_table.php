<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mdl_items', function (Blueprint $table) {
            $table->id();
            $table->string('ruang')->nullable();
            $table->string('item')->nullable();
            $table->float('panjang')->nullable();
            $table->float('lebar')->nullable();
            $table->float('tinggi')->nullable();
            $table->string('satuan')->nullable();
            $table->integer('harga')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('foto')->nullable();
            $table->timestamps();
            $table->string('type')->default('mdl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mdl_items');
    }
};
