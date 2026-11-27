<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
use App\Models\MpesaTransaction;
use App\Models\Student;
use App\Services\MpesaService;
use App\Services\SchoolNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MpesaController extends Controller
{
    public function stkPush(Request $request, MpesaService $mpesa)
    {
        $validated = $request->validate([
            'fee_payment_id' => ['required', 'integer', 'exists:fee_payments,id'],
            'phone' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'integer', 'min:1'],
        ]);

        $feePayment = FeePayment::whereKey($validated['fee_payment_id'])
            ->whereIn('student_id', Student::where('parent_id', Auth::id())->select('id'))
            ->firstOrFail();

        $balance = max(0, (float) $feePayment->amount_due - (float) $feePayment->amount_paid);
        if ($balance <= 0 || $validated['amount'] > $balance) {
            return back()->withErrors([
                'amount' => 'Enter an amount no greater than the outstanding fee balance.',
            ])->withInput();
        }

        try {
            $response = $mpesa->stkPush(
                $validated['phone'],
                (int) $validated['amount'],
                (string) $feePayment->id,
                'School Fees'
            );
        } catch (Throwable $exception) {
            Log::error('M-Pesa STK Push could not be initiated.', [
                'fee_payment_id' => $feePayment->id,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return back()->withErrors([
                'mpesa' => 'We could not start the M-Pesa request. Please check the phone number and try again.',
            ]);
        }

        $checkoutRequestId = data_get($response, 'CheckoutRequestID');
        if ((string) data_get($response, 'ResponseCode') !== '0' || !is_string($checkoutRequestId) || $checkoutRequestId === '') {
            Log::warning('M-Pesa STK Push returned no valid checkout request.', [
                'fee_payment_id' => $feePayment->id,
                'response_code' => data_get($response, 'ResponseCode'),
                'description' => data_get($response, 'ResponseDescription'),
            ]);

            return back()->withErrors([
                'mpesa' => 'M-Pesa did not accept the payment request. Please try again.',
            ]);
        }

        DB::transaction(function () use ($feePayment, $checkoutRequestId, $validated): void {
            $lockedPayment = FeePayment::whereKey($feePayment->id)->lockForUpdate()->firstOrFail();
            $lockedPayment->update([
                'payment_method' => 'mpesa',
                'checkout_request_id' => $checkoutRequestId,
                'transaction_ref' => null,
                'mpesa_receipt' => null,
                'mpesa_pending_amount' => $validated['amount'],
                'mpesa_status' => 'pending',
                'mpesa_message' => null,
            ]);
            MpesaTransaction::create([
                'fee_payment_id' => $lockedPayment->id,
                'checkout_request_id' => $checkoutRequestId,
                'amount' => $validated['amount'],
                'status' => 'pending',
            ]);
        });

        return back()->with('success', 'M-Pesa payment request sent. Follow the instructions on your phone, then refresh the payment status.');
    }

    public function status(
        FeePayment $feePayment,
        MpesaService $mpesa,
        SchoolNotificationService $notifications
    ): JsonResponse
    {
        abort_unless(
            Student::where('id', $feePayment->student_id)
                ->where('parent_id', Auth::id())
                ->exists(),
            404
        );

        if (!$feePayment->mpesa_status && $feePayment->checkout_request_id && !$feePayment->mpesa_receipt) {
            $feePayment->update(['mpesa_status' => 'pending']);
        }

        $message = null;
        if ($feePayment->mpesa_status === 'pending' && $feePayment->checkout_request_id) {
            try {
                $query = $mpesa->stkPushQuery($feePayment->checkout_request_id);
                $resultCode = data_get($query, 'ResultCode');

                if (is_numeric($resultCode) && (int) $resultCode === 0) {
                    $requestedAmount = $feePayment->mpesa_pending_amount
                        ?? MpesaTransaction::where('checkout_request_id', $feePayment->checkout_request_id)->value('amount');
                    $paidAmount = data_get($query, 'Amount') ?? $requestedAmount;
                    $receipt = data_get($query, 'MpesaReceiptNumber');
                    $applied = is_numeric($paidAmount) && (float) $paidAmount > 0
                        ? $this->applySuccessfulPayment(
                            $feePayment->checkout_request_id,
                            (float) $paidAmount,
                            is_string($receipt) && trim($receipt) !== '' ? trim($receipt) : null,
                        )
                        : null;

                    if ($applied && $applied['applied']) {
                        $feePayment = $applied['payment'];
                        $notifications->paymentConfirmed($feePayment, $applied['amount']);
                        $message = $this->paymentMessage($feePayment, $applied['amount']);
                    }
                } elseif (is_numeric($resultCode) && (int) $resultCode !== 0) {
                    $message = $this->markPaymentFailed(
                        $feePayment->checkout_request_id,
                        (string) $resultCode,
                        (string) data_get($query, 'ResultDesc', '')
                    );
                }
            } catch (Throwable $exception) {
                Log::warning('M-Pesa status could not be confirmed by STK Push Query.', [
                    'fee_payment_id' => $feePayment->id,
                    'checkout_request_id' => $feePayment->checkout_request_id,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);
                $message = 'Payment status is temporarily unavailable. We will keep checking automatically.';
            }
        }

        $feePayment->refresh();
        $balance = max(0, (float) $feePayment->amount_due - (float) $feePayment->amount_paid);
        $statusLabel = $balance <= 0 && (float) $feePayment->amount_due > 0
            ? 'Paid'
            : ((float) $feePayment->amount_paid > 0 ? 'Partial' : 'Unpaid');
        $legacyStatusLabel = match ($statusLabel) {
            'Paid' => 'Fully Paid',
            'Partial' => 'Partial Payment',
            default => 'Unpaid',
        };
        $studentIds = Student::where('parent_id', Auth::id())->select('id');
        $invoices = FeePayment::whereIn('student_id', $studentIds)->get(['amount_due', 'amount_paid']);
        $totalBilled = (float) $invoices->sum('amount_due');
        $totalPaid = (float) $invoices->sum('amount_paid');
        $outstandingBalance = (float) $invoices->sum(
            fn (FeePayment $invoice) => max(0, (float) $invoice->amount_due - (float) $invoice->amount_paid)
        );
        $methodRef = $feePayment->mpesa_receipt
            ?: $feePayment->transaction_ref
            ?: $feePayment->checkout_request_id;
        $message ??= $feePayment->mpesa_status === 'failed'
            ? ($feePayment->mpesa_message ?: 'The M-Pesa payment was not completed. Please try again.')
            : ($feePayment->mpesa_status === 'pending'
                ? 'Payment is still pending. We will keep checking automatically.'
                : ($feePayment->mpesa_receipt
                    ? $this->paymentMessage($feePayment, 0)
                    : 'No pending M-Pesa payment was found.'));

        return response()->json([
            'mpesa_status' => $feePayment->mpesa_status,
            'fee_id' => $feePayment->id,
            'amount_due' => (float) $feePayment->amount_due,
            'amount_paid' => (float) $feePayment->amount_paid,
            'balance' => $balance,
            'status' => $statusLabel,
            'status_label' => $legacyStatusLabel,
            'mpesa_receipt_number' => $feePayment->mpesa_receipt,
            'mpesa_receipt' => $feePayment->mpesa_receipt,
            'complete' => $balance <= 0 && (float) $feePayment->amount_due > 0,
            'method_ref' => $methodRef,
            'total_billed' => $totalBilled,
            'total_paid' => $totalPaid,
            'outstanding_balance' => $outstandingBalance,
            'message' => $message,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function callback(Request $request, SchoolNotificationService $notifications): JsonResponse
    {
        $callback = $request->input('Body.stkCallback');
        if (!is_array($callback)) {
            Log::warning('M-Pesa callback did not contain an STK callback body.');

            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Invalid callback body'], 400);
        }

        $checkoutRequestId = data_get($callback, 'CheckoutRequestID');
        $resultCode = data_get($callback, 'ResultCode');
        if (!is_numeric($resultCode)) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Callback received']);
        }

        if ((int) $resultCode !== 0) {
            if (is_string($checkoutRequestId) && $checkoutRequestId !== '') {
                $this->markPaymentFailed(
                    $checkoutRequestId,
                    (string) $resultCode,
                    (string) data_get($callback, 'ResultDesc', '')
                );
            }

            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Callback received']);
        }

        $items = data_get($callback, 'CallbackMetadata.Item', []);
        if (!is_array($items)) {
            Log::warning('Successful M-Pesa callback metadata was invalid.', [
                'checkout_request_id' => $checkoutRequestId,
            ]);

            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Callback received']);
        }

        $amount = data_get(collect($items)->firstWhere('Name', 'Amount'), 'Value');
        $receipt = data_get(collect($items)->firstWhere('Name', 'MpesaReceiptNumber'), 'Value');

        if (!is_string($checkoutRequestId) || $checkoutRequestId === ''
            || !is_numeric($amount) || (float) $amount <= 0
            || !is_string($receipt) || trim($receipt) === '') {
            Log::warning('Successful M-Pesa callback was missing payment details.', [
                'checkout_request_id' => $checkoutRequestId,
            ]);

            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Callback received']);
        }

        $applied = $this->applySuccessfulPayment(
            $checkoutRequestId,
            (float) $amount,
            trim($receipt)
        );

        if ($applied && $applied['applied']) {
            $notifications->paymentConfirmed($applied['payment'], $applied['amount']);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Callback received']);
    }

    private function applySuccessfulPayment(
        string $checkoutRequestId,
        float $paidAmount,
        ?string $receipt
    ): ?array {
        return DB::transaction(function () use ($checkoutRequestId, $paidAmount, $receipt): ?array {
            $transaction = MpesaTransaction::where('checkout_request_id', $checkoutRequestId)
                ->lockForUpdate()
                ->first();

            $feePayment = $transaction
                ? FeePayment::whereKey($transaction->fee_payment_id)->lockForUpdate()->first()
                : FeePayment::where('checkout_request_id', $checkoutRequestId)->lockForUpdate()->first();

            if (!$feePayment) {
                Log::warning('M-Pesa payment did not match a fee invoice.', [
                    'checkout_request_id' => $checkoutRequestId,
                ]);
                return null;
            }

            if (!$transaction) {
                $requestedAmount = $feePayment->mpesa_pending_amount;
                if (!is_numeric($requestedAmount)) {
                    Log::warning('M-Pesa payment has no matching requested amount.', [
                        'fee_payment_id' => $feePayment->id,
                        'checkout_request_id' => $checkoutRequestId,
                    ]);
                    return null;
                }

                $transaction = MpesaTransaction::create([
                    'fee_payment_id' => $feePayment->id,
                    'checkout_request_id' => $checkoutRequestId,
                    'amount' => $requestedAmount,
                    'status' => 'pending',
                ]);
            }

            if (round($paidAmount * 100) !== round((float) $transaction->amount * 100)) {
                Log::warning('M-Pesa payment amount did not match the requested amount.', [
                    'fee_payment_id' => $feePayment->id,
                    'checkout_request_id' => $checkoutRequestId,
                    'payment_amount' => $paidAmount,
                    'requested_amount' => $transaction->amount,
                ]);
                return null;
            }

            if ($receipt !== null) {
                $duplicateReceipt = MpesaTransaction::where('mpesa_receipt', $receipt)
                    ->where('id', '!=', $transaction->id)
                    ->exists();
                if ($duplicateReceipt) {
                    Log::warning('M-Pesa receipt was already applied to another transaction.', [
                        'fee_payment_id' => $feePayment->id,
                        'mpesa_receipt' => $receipt,
                    ]);
                    return null;
                }
            }

            if ($transaction->status === 'completed') {
                if ($receipt !== null && !$transaction->mpesa_receipt) {
                    $transaction->update(['mpesa_receipt' => $receipt]);
                    if ($feePayment->checkout_request_id === $checkoutRequestId) {
                        $feePayment->update([
                            'mpesa_receipt' => $receipt,
                            'transaction_ref' => $receipt,
                        ]);
                    }
                }

                return [
                    'payment' => $feePayment->fresh(),
                    'amount' => (float) $transaction->amount,
                    'applied' => false,
                ];
            }

            $newAmountPaid = min(
                (float) $feePayment->amount_due,
                (float) $feePayment->amount_paid + (float) $transaction->amount
            );
            $balance = max(0, (float) $feePayment->amount_due - $newAmountPaid);
            $isCurrentRequest = $feePayment->checkout_request_id === $checkoutRequestId;

            $transaction->update([
                'mpesa_receipt' => $receipt,
                'status' => 'completed',
                'result_code' => '0',
                'result_description' => 'Payment completed successfully.',
                'completed_at' => now(),
            ]);
            $feePayment->update([
                'amount_paid' => $newAmountPaid,
                'status' => $balance <= 0 ? 'paid' : ($newAmountPaid > 0 ? 'partial' : 'pending'),
                'payment_method' => 'mpesa',
                'paid_at' => now(),
                'mpesa_receipt' => $receipt ?? $feePayment->mpesa_receipt,
                'transaction_ref' => $receipt ?? $checkoutRequestId,
                'mpesa_status' => $isCurrentRequest ? 'completed' : $feePayment->mpesa_status,
                'mpesa_message' => $isCurrentRequest ? null : $feePayment->mpesa_message,
                'mpesa_pending_amount' => $isCurrentRequest ? null : $feePayment->mpesa_pending_amount,
            ]);

            return [
                'payment' => $feePayment->fresh(),
                'amount' => (float) $transaction->amount,
                'applied' => true,
            ];
        });
    }

    private function markPaymentFailed(string $checkoutRequestId, string $resultCode, string $description): string
    {
        $message = match ($resultCode) {
            '1032' => 'The M-Pesa payment was cancelled on your phone.',
            '1037' => 'The M-Pesa request timed out. Please try again.',
            '1' => 'The M-Pesa payment could not be completed. Please check your balance and try again.',
            default => 'The M-Pesa payment was not completed. Please try again.',
        };

        DB::transaction(function () use ($checkoutRequestId, $resultCode, $description, $message): void {
            $transaction = MpesaTransaction::where('checkout_request_id', $checkoutRequestId)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                $legacyPayment = FeePayment::where('checkout_request_id', $checkoutRequestId)
                    ->lockForUpdate()
                    ->first();
                if (!$legacyPayment) {
                    return;
                }

                $transaction = MpesaTransaction::create([
                    'fee_payment_id' => $legacyPayment->id,
                    'checkout_request_id' => $checkoutRequestId,
                    'amount' => $legacyPayment->mpesa_pending_amount ?? 0,
                    'status' => 'pending',
                ]);
            }

            if ($transaction->status === 'completed') {
                return;
            }

            $transaction->update([
                'status' => 'failed',
                'result_code' => $resultCode,
                'result_description' => $description ?: $message,
            ]);
            $feePayment = FeePayment::whereKey($transaction->fee_payment_id)->lockForUpdate()->first();
            if ($feePayment && $feePayment->checkout_request_id === $checkoutRequestId) {
                $feePayment->update([
                    'mpesa_status' => 'failed',
                    'mpesa_message' => $message,
                    'mpesa_pending_amount' => null,
                ]);
            }
        });

        return $message;
    }

    private function paymentMessage(FeePayment $feePayment, float $amount): string
    {
        $balance = max(0, (float) $feePayment->amount_due - (float) $feePayment->amount_paid);

        return $amount > 0
            ? 'KES ' . number_format($amount) . ' received! Balance remaining: KES ' . number_format($balance) . '.'
            : 'Payment confirmed. Balance remaining: KES ' . number_format($balance) . '.';
    }
}
