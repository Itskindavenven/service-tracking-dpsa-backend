<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('work_scopes', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50)->index(); // 'design', 'production', 'delivery', etc.
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('order_index')->default(0)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_scopes');
    }
};
