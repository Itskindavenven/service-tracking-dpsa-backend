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
        Schema::table('project_items', function (Blueprint $table) {
            if (!Schema::hasColumn('project_items', 'divisi')) {
                $table->enum('divisi', [
                    'KJAS', 'KPSA', 'SMB', 'ASD', 'UISA', 'SDB', 'DPSA', 'Supplier'
                ])->nullable()->after('foto');
            }

            if (!Schema::hasColumn('project_items', 'material_status')) {
                $table->enum('material_status', ['waiting', 'completed'])
                    ->default('waiting')
                    ->after('divisi');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_items', function (Blueprint $table) {
            //
        });
    }
};
