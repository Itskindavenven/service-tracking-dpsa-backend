<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'order_type')) {
                $table->enum('order_type', ['mdl', 'custom'])->default('mdl');
            }
            if (!Schema::hasColumn('projects', 'design_status')) {
                $table->enum('design_status', ['none', 'waiting', 'in_progress', 'finished'])->default('none');
            }
            if (!Schema::hasColumn('projects', 'approval_status')) {
                $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending');
            }
            if (!Schema::hasColumn('projects', 'sph_file')) {
                $table->string('sph_file')->nullable();
            }
            if (!Schema::hasColumn('projects', 'description')) {
                $table->text('description')->nullable();
            }
            if (!Schema::hasColumn('projects', 'status')) {
                $table->string('status')->default('waiting_for_marketing');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
