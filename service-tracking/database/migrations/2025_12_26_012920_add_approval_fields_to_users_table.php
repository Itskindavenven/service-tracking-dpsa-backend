<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Account approval status
            $table->enum('account_status', ['pending', 'approved', 'rejected'])
                ->default('pending')
                ->after('email_verified_at');

            // Approval tracking
            $table->timestamp('approved_at')->nullable()->after('account_status');
            $table->foreignId('approved_by')->nullable()->constrained('users')->after('approved_at');

            // Rejection reason
            $table->text('rejection_reason')->nullable()->after('approved_by');
        });

        // Auto-approve all existing users
        DB::table('users')->update([
            'account_status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['account_status', 'approved_at', 'approved_by', 'rejection_reason']);
        });
    }
};
