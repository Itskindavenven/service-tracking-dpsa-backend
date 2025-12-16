<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_items', function (Blueprint $table) {
            if (!Schema::hasColumn('project_items', 'material_status')) {
                $table->string('material_status')->nullable()->after('divisi');
                $table->date('material_date')->nullable();
                $table->string('material_pic')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('project_items', function (Blueprint $table) {
            $table->dropColumn(['material_status', 'material_date', 'material_pic']);
        });
    }
};