<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MpesaService
{
    private function baseUrl(): string
    {
        return config('services.mpesa.env') === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    /**
     * Fetch & cache OAuth access token (expires in 3600s; cached for 3500s).
     */
    public function getAccessToken(): string
    {
        return Cache::remember('mpesa_access_token', 3500, function () {
            $response = Http::withBasicAuth(
                config('services.mpesa.consumer_key'),
                config('services.mpesa.consumer_secret')
            )->get($this->baseUrl() . '/oauth/v1/generate?grant_type=client_credentials');

            if ($response->failed() || empty($response->json('access_token'))) {
                throw new RuntimeException('Failed to authenticate with Safaricom Daraja: ' . $response->body());
            }

            return $response->json('access_token');
        });
    }

    /**
     * Normalize Kenyan phone numbers (07XX, 01XX, +2547XX) into 2547XXXXXXXX.
     */
    public function formatPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '254' . substr($digits, 1);
        }

        if (strlen($digits) === 9 && (str_starts_with($digits, '7') || str_starts_with($digits, '1'))) {
            return '254' . $digits;
        }

        return $digits;
    }

    /**
     * Trigger Lipa Na M-Pesa Online (STK Push).
     */
    public function stkPush(string $phone, int $amount, string $accountRef, string $description = 'School Fees'): array
    {
        $shortcode = config('services.mpesa.shortcode');
        $passkey   = config('services.mpesa.passkey');
        $timestamp = now('Africa/Nairobi')->format('YmdHis');
        $password  = base64_encode($shortcode . $passkey . $timestamp);

        $response = Http::withToken($this->getAccessToken())
            ->post($this->baseUrl() . '/mpesa/stkpush/v1/processrequest', [
                'BusinessShortCode' => $shortcode,
                'Password'          => $password,
                'Timestamp'         => $timestamp,
                'TransactionType'   => 'CustomerPayBillOnline',
                'Amount'            => $amount,
                'PartyA'            => $this->formatPhone($phone),
                'PartyB'            => $shortcode,
                'PhoneNumber'       => $this->formatPhone($phone),
                'CallBackURL'       => config('services.mpesa.callback_url'),
                'AccountReference'  => substr($accountRef, 0, 12),
                'TransactionDesc'   => substr($description, 0, 13),
            ]);

        if ($response->failed()) {
            throw new RuntimeException('STK Push failed: ' . $response->body());
        }

        return $response->json();
    }

    public function stkPushQuery(string $checkoutRequestId): array
    {
        $shortcode = config('services.mpesa.shortcode');
        $passkey = config('services.mpesa.passkey');
        $timestamp = now('Africa/Nairobi')->format('YmdHis');
        $password = base64_encode($shortcode . $passkey . $timestamp);

        $response = Http::withToken($this->getAccessToken())
            ->post($this->baseUrl() . '/mpesa/stkpushquery/v1/query', [
                'BusinessShortCode' => $shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $checkoutRequestId,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('STK Push status query failed: ' . $response->body());
        }

        $result = $response->json();
        if (!is_array($result)) {
            throw new RuntimeException('STK Push status query returned an invalid response.');
        }

        return $result;
    }
}
