<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->string('mpesa_status')->nullable()->index();
            $table->text('mpesa_message')->nullable();
        });

        Schema::create('mpesa_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_payment_id')->constrained()->cascadeOnDelete();
            $table->string('checkout_request_id')->unique();
            $table->string('mpesa_receipt')->nullable()->unique();
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending')->index();
            $table->string('result_code')->nullable();
            $table->text('result_description')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpesa_transactions');

        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropIndex(['mpesa_status']);
            $table->dropColumn(['mpesa_status', 'mpesa_message']);
        });
    }
};
