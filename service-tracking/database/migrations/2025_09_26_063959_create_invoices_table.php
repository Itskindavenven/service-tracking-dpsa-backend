<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            
            // Relasi ke project (wajib)
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            
            // Relasi ke user keuangan (nullable jika user dihapus)
            $table->foreignId('finance_id')->nullable()->constrained('users')->nullOnDelete(); 
            
            $table->string('invoice_number')->unique();
            $table->string('termin'); // Termin 1, Pelunasan, dll
            $table->decimal('amount', 15, 2);
            $table->date('due_date');
            
            // Status pembayaran
            $table->string('status')->default('unpaid'); // unpaid, waiting_verification, paid
            
            // Bukti bayar
            $table->string('payment_proof_path')->nullable();
            $table->timestamp('paid_at')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};