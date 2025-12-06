<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Change status column to simple string with length 50 and default 'unpaid'
            // This removes ENUM restrictions or length limits if any existed
            $table->string('status', 50)->default('unpaid')->change();
        });
    }

    public function down(): void
    {
        // Optional: revert logic if needed
    }
};