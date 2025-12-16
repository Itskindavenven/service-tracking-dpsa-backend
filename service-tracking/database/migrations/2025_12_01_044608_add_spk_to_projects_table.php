<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('projects', function (Blueprint $table) {
            // Cek dulu biar gak error kalau kolom sudah ada
            if (!Schema::hasColumn('projects', 'spk_number')) {
                $table->string('spk_number')->nullable()->after('status');
            }
            if (!Schema::hasColumn('projects', 'spk_file')) {
                $table->string('spk_file')->nullable()->after('spk_number');
            }
        });
    }

    public function down()
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['spk_number', 'spk_file']);
        });
    }
};