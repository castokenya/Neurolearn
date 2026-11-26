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
        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('term')->default('Term 1 - 2026');
            $table->decimal('amount_due', 10, 2)->default(25000.00);
            $table->decimal('amount_paid', 10, 2)->default(0.00);
            $table->enum('payment_method', ['mpesa', 'bank_transfer', 'card', 'cash', 'bursary'])->default('mpesa');
            $table->string('transaction_ref')->nullable(); // e.g. M-Pesa code QK89...
            $table->enum('status', ['paid', 'partial', 'pending'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
    }
};
