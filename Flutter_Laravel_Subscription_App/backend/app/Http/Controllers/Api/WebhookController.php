<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Razorpay Webhook handler.
 *
 * Route: POST /api/webhooks/razorpay  (public — no Sanctum auth)
 *
 * Configure in Razorpay Dashboard → Settings → Webhooks:
 *   URL:    https://your-domain.com/api/webhooks/razorpay
 *   Events: payment.captured
 *
 * Required .env:
 *   RAZORPAY_WEBHOOK_SECRET  – set when creating the webhook in the Razorpay dashboard
 */
class WebhookController extends Controller
{
    public function razorpay(Request $request): JsonResponse
    {
        // ── Verify webhook signature ──────────────────────────────────────────
        $webhookSecret = config('services.razorpay.webhook_secret');

        if (empty($webhookSecret)) {
            Log::warning('Razorpay webhook received but RAZORPAY_WEBHOOK_SECRET is not configured.');
            // Return 200 so Razorpay does not keep retrying while unconfigured.
            return response()->json(['success' => true, 'message' => 'Webhook secret not configured.']);
        }

        $rawBody           = $request->getContent();
        $receivedSignature = $request->header('X-Razorpay-Signature', '');

        $expectedSignature = hash_hmac('sha256', $rawBody, $webhookSecret);

        if (! hash_equals($expectedSignature, $receivedSignature)) {
            Log::warning('Razorpay webhook signature mismatch', [
                'received' => $receivedSignature,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ], 400);
        }

        // ── Parse payload ─────────────────────────────────────────────────────
        $payload = $request->json()->all();
        $event   = $payload['event'] ?? '';

        Log::info('Razorpay webhook received', ['event' => $event]);

        if ($event === 'payment.captured') {
            $this->handlePaymentCaptured($payload);
        }

        // Always return 200 to prevent Razorpay from retrying.
        return response()->json(['success' => true]);
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function handlePaymentCaptured(array $payload): void
    {
        $razorpayOrderId   = $payload['payload']['payment']['entity']['order_id']   ?? null;
        $razorpayPaymentId = $payload['payload']['payment']['entity']['id']          ?? null;

        if (! $razorpayOrderId || ! $razorpayPaymentId) {
            Log::warning('Razorpay webhook: payment.captured missing order_id or payment_id', $payload);
            return;
        }

        // Find the pending payment for this order.
        $payment = Payment::where('gateway_order_id', $razorpayOrderId)
            ->first();

        if (! $payment) {
            Log::warning('Razorpay webhook: no payment record found for order', [
                'order_id' => $razorpayOrderId,
            ]);
            return;
        }

        // ── Idempotency guard: skip if already processed ───────────────────────
        if ($payment->status === 'paid') {
            Log::info('Razorpay webhook: payment already paid, skipping', [
                'order_id'   => $razorpayOrderId,
                'payment_id' => $payment->id,
            ]);
            return;
        }

        // ── Activate subscription ─────────────────────────────────────────────
        DB::transaction(function () use ($payment, $razorpayPaymentId, $payload) {
            $payment->update([
                'gateway_payment_id' => $razorpayPaymentId,
                'status'             => 'paid',
                'paid_at'            => now(),
                'gateway_response'   => $payload['payload']['payment']['entity'] ?? null,
            ]);

            if ($payment->subscription && $payment->subscription->status === 'pending') {
                $payment->subscription->update(['status' => 'active']);

                Log::info('Razorpay webhook: subscription activated via webhook', [
                    'subscription_id' => $payment->subscription_id,
                    'order_id'        => $razorpayOrderId,
                ]);
            }
        });
    }
}
