<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->string('checkout_request_id')->nullable()->index();
            $table->string('mpesa_receipt')->nullable();
            $table->decimal('mpesa_pending_amount', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropIndex(['checkout_request_id']);
            $table->dropColumn(['checkout_request_id', 'mpesa_receipt', 'mpesa_pending_amount']);
        });
    }
};
