<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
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

        $feePayment->update([
            'payment_method' => 'mpesa',
            'checkout_request_id' => $checkoutRequestId,
            'mpesa_receipt' => null,
            'mpesa_pending_amount' => $validated['amount'],
        ]);

        return back()->with('success', 'M-Pesa payment request sent. Follow the instructions on your phone, then refresh the payment status.');
    }

    public function status(FeePayment $feePayment): JsonResponse
    {
        abort_unless(
            Student::where('id', $feePayment->student_id)
                ->where('parent_id', Auth::id())
                ->exists(),
            404
        );

        $balance = max(0, (float) $feePayment->amount_due - (float) $feePayment->amount_paid);
        $fullyPaid = (float) $feePayment->amount_due > 0 && $balance <= 0;
        $partialPayment = (float) $feePayment->amount_paid > 0 && !$fullyPaid;
        $statusLabel = $fullyPaid ? 'Fully Paid' : ($partialPayment ? 'Partial Payment' : 'Unpaid');

        return response()->json([
            'status' => $feePayment->status,
            'status_label' => $statusLabel,
            'amount_due' => (float) $feePayment->amount_due,
            'amount_paid' => (float) $feePayment->amount_paid,
            'balance' => $balance,
            'mpesa_receipt' => $feePayment->mpesa_receipt,
            'complete' => $fullyPaid,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function callback(Request $request, SchoolNotificationService $notifications): JsonResponse
    {
        $callback = $request->input('Body.stkCallback');
        if (!is_array($callback)) {
            Log::warning('M-Pesa callback did not contain an STK callback body.');

            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Invalid callback body'], 400);
        }

        if (!is_numeric(data_get($callback, 'ResultCode')) || (int) data_get($callback, 'ResultCode') !== 0) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Callback received']);
        }

        $checkoutRequestId = data_get($callback, 'CheckoutRequestID');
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

        $confirmedPayment = DB::transaction(function () use ($checkoutRequestId, $amount, $receipt): ?FeePayment {
            $feePayment = FeePayment::where('checkout_request_id', $checkoutRequestId)
                ->lockForUpdate()
                ->first();

            if (!$feePayment) {
                Log::warning('M-Pesa callback did not match a fee payment.', [
                    'checkout_request_id' => $checkoutRequestId,
                ]);
                return null;
            }

            if ($feePayment->mpesa_receipt !== null) {
                return null;
            }

            if (FeePayment::where('mpesa_receipt', trim($receipt))
                ->where('id', '!=', $feePayment->id)
                ->exists()) {
                Log::warning('M-Pesa callback receipt was already applied to another payment.', [
                    'fee_payment_id' => $feePayment->id,
                    'mpesa_receipt' => trim($receipt),
                ]);
                return null;
            }

            if ((float) $amount !== (float) $feePayment->mpesa_pending_amount) {
                Log::warning('M-Pesa callback amount did not match the requested payment amount.', [
                    'fee_payment_id' => $feePayment->id,
                    'callback_amount' => $amount,
                    'requested_amount' => $feePayment->mpesa_pending_amount,
                ]);
                return null;
            }

            $newAmountPaid = (float) $feePayment->amount_paid + (float) $amount;
            $fullyPaid = $newAmountPaid >= (float) $feePayment->amount_due;

            $feePayment->update([
                'amount_paid' => $newAmountPaid,
                'status' => $fullyPaid ? 'paid' : 'partial',
                'paid_at' => $fullyPaid ? now() : $feePayment->paid_at,
                'mpesa_receipt' => trim($receipt),
                'transaction_ref' => trim($receipt),
                'mpesa_pending_amount' => null,
            ]);

            return $feePayment;
        });

        if ($confirmedPayment) {
            $notifications->paymentConfirmed($confirmedPayment, (float) $amount);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Callback received']);
    }
}
