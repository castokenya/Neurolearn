<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MpesaTransaction extends Model
{
    protected $fillable = [
        'fee_payment_id',
        'checkout_request_id',
        'mpesa_receipt',
        'amount',
        'status',
        'result_code',
        'result_description',
        'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'completed_at' => 'datetime',
    ];

    public function feePayment()
    {
        return $this->belongsTo(FeePayment::class);
    }
}
