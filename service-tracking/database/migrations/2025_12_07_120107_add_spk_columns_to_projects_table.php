<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // Cek satu per satu biar aman
            if (!Schema::hasColumn('projects', 'spk_number')) {
                $table->string('spk_number')->nullable()->after('status');
            }
            if (!Schema::hasColumn('projects', 'spk_file')) {
                $table->string('spk_file')->nullable()->after('spk_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'spk_file')) $table->dropColumn('spk_file');
            if (Schema::hasColumn('projects', 'spk_number')) $table->dropColumn('spk_number');
        });
    }
};