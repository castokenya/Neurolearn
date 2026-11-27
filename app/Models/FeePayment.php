<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeePayment extends Model
{
    protected $fillable = [
        'student_id',
        'guardian_id',
        'term',
        'amount_due',
        'amount_paid',
        'payment_method',
        'transaction_ref',
        'status',
        'paid_at',
        'checkout_request_id',
        'mpesa_receipt',
        'mpesa_pending_amount',
        'mpesa_status',
        'mpesa_message',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'amount_due' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'mpesa_pending_amount' => 'decimal:2',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function guardian()
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function mpesaTransactions()
    {
        return $this->hasMany(MpesaTransaction::class);
    }
}
