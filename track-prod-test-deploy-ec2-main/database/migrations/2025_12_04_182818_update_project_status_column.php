<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // Change status column to simple string with default 'negotiation'
            // This removes ENUM restrictions if any existed
            $table->string('status', 50)->default('negotiation')->change();
        });
    }

    public function down(): void
    {
        // Optional: revert logic if needed
    }
};