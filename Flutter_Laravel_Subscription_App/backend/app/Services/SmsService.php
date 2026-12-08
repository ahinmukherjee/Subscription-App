<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fast2SMS OTP delivery service.
 *
 * Required environment variables (see .env.example):
 *   FAST2SMS_API_KEY   – Your Fast2SMS API key (account > dev API)
 *   FAST2SMS_SENDER_ID – Optional sender ID (default: FSTSMS)
 *
 * Get credentials at: https://www.fast2sms.com
 * Free trial includes a small balance for testing.
 */
class SmsService
{
    private bool $configured;

    public function __construct()
    {
        $this->configured = ! empty(config('services.fast2sms.api_key'));
    }

    /**
     * Send a 6-digit OTP to the given phone number.
     *
     * Returns true on success, false on failure.
     * Never throws — caller logs + degrades gracefully.
     */
    public function sendOtp(string $phone, string $otp): bool
    {
        if (! $this->configured) {
            // Development fallback: log the OTP locally instead of sending SMS.
            Log::channel('single')->info('[SMS-DEV] OTP for '.$phone.': '.$otp);

            return true; // Treat as "sent" in development so the flow works.
        }

        try {
            $response = Http::withHeaders([
                'authorization' => config('services.fast2sms.api_key'),
                'Content-Type'  => 'application/json',
            ])->post('https://www.fast2sms.com/dev/bulkV2', [
                'route'    => 'otp',
                'variables_values' => $otp,
                'flash'    => 0,
                'numbers'  => $phone,
            ]);

            $body = $response->json();

            if ($response->successful() && ($body['return'] ?? false) === true) {
                return true;
            }

            Log::warning('Fast2SMS send failed', [
                'phone'  => $phone,
                'status' => $response->status(),
                // Do NOT log the OTP here.
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::error('Fast2SMS exception: '.$e->getMessage());

            return false;
        }
    }
}
