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

            if (!Schema::hasColumn('projects', 'dokubah_file')) {
                $table->string('dokubah_file')->nullable();
            }

            if (!Schema::hasColumn('projects', 'dokubah_status')) {
                $table->enum('dokubah_status', [
                    'not_uploaded',  
                    'uploaded',      // baru diupload PPIC
                    'revised',       // jika upload revisi
                ])->default('not_uploaded');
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
