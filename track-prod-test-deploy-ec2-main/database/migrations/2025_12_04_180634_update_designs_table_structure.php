<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('designs', function (Blueprint $table) {
            // Kita gunakan 'column exists' check manual atau try-catch 
            // agar aman jika kolom sudah ada.
            
            if (!Schema::hasColumn('designs', 'project_id')) {
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('designs', 'user_id')) {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('designs', 'title')) {
                $table->string('title')->nullable();
            }
            if (!Schema::hasColumn('designs', 'file_path')) {
                $table->string('file_path');
            }
            if (!Schema::hasColumn('designs', 'type')) {
                $table->string('type')->default('initial'); // initial, revision, final
            }
            if (!Schema::hasColumn('designs', 'status')) {
                $table->string('status')->default('pending'); // pending, approved, rejected
            }
        });
    }

    public function down(): void
    {
        // Tidak perlu drop kolom agar data aman saat rollback parsial
    }
};