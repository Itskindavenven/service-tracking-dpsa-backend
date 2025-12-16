<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Check and add columns if they don't exist
            if (!Schema::hasColumn('invoices', 'finance_id')) {
                $table->foreignId('finance_id')->nullable()->constrained('users')->nullOnDelete()->after('project_id');
            }
            if (!Schema::hasColumn('invoices', 'invoice_number')) {
                $table->string('invoice_number')->unique()->after('finance_id');
            }
            if (!Schema::hasColumn('invoices', 'termin')) {
                $table->string('termin')->after('invoice_number');
            }
            if (!Schema::hasColumn('invoices', 'amount')) {
                $table->decimal('amount', 15, 2)->after('termin');
            }
            if (!Schema::hasColumn('invoices', 'due_date')) {
                $table->date('due_date')->after('amount');
            }
            if (!Schema::hasColumn('invoices', 'status')) {
                $table->string('status')->default('unpaid')->after('due_date');
            }
            if (!Schema::hasColumn('invoices', 'payment_proof_path')) {
                $table->string('payment_proof_path')->nullable()->after('status');
            }
            if (!Schema::hasColumn('invoices', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('payment_proof_path');
            }
        });
    }

    public function down(): void
    {
        // Optional: Drop columns if rolling back
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['finance_id', 'invoice_number', 'termin', 'amount', 'due_date', 'status', 'payment_proof_path', 'paid_at']);
        });
    }
};