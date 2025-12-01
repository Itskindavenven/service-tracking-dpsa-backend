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
            if (!Schema::hasColumn('projects', 'spk_number')) {
                $table->string('spk_number')->nullable()->after('sph_file');
            }
            if (!Schema::hasColumn('projects', 'spk_file')) {
                $table->string('spk_file')->nullable()->after('spk_number');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['spk_number', 'spk_file']);
        });
    }
};
