<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Razorpay payment flow:
 *
 *  1. POST /api/payments/create-order  → create Razorpay order, return order_id
 *  2. Flutter SDK opens Razorpay checkout (uses order_id)
 *  3. User pays; Razorpay returns payment_id + signature to the app
 *  4. POST /api/payments/verify        → verify HMAC signature, activate subscription
 *
 * Required .env variables:
 *   RAZORPAY_KEY_ID       – from Razorpay dashboard > Settings > API Keys
 *   RAZORPAY_KEY_SECRET   – from Razorpay dashboard > Settings > API Keys
 *   RAZORPAY_WEBHOOK_SECRET – set in Razorpay dashboard > Webhooks (for webhook endpoint)
 *
 * Get credentials: https://dashboard.razorpay.com/app/keys
 */
class PaymentController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/payments/create-order
    //
    // Body: { "subscription_id": 1 }
    //
    // Returns a Razorpay order_id the Flutter SDK needs.
    // Amount is calculated server-side from the plan price — never trusted from the client.
    // ─────────────────────────────────────────────────────────────────────────

    public function createOrder(Request $request): JsonResponse
    {
        $this->requireRazorpayConfig();

        $validated = $request->validate([
            'subscription_id' => ['required', 'integer', 'exists:subscriptions,id'],
        ]);

        $subscription = Subscription::with('plan')
            ->where('id', $validated['subscription_id'])
            ->where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->firstOrFail();

        // Amount in paise (Razorpay expects integer paise for INR).
        // Calculated from the database — client-provided amounts are never trusted.
        $amountPaise = (int) round($subscription->plan->price * 100);

        try {
            $response = Http::withBasicAuth(
                config('services.razorpay.key_id'),
                config('services.razorpay.key_secret')
            )->post('https://api.razorpay.com/v1/orders', [
                'amount'          => $amountPaise,
                'currency'        => 'INR',
                'receipt'         => 'sub_'.$subscription->id,
                'payment_capture' => 1,
            ]);

            if (! $response->successful()) {
                Log::error('Razorpay order creation failed', [
                    'status'       => $response->status(),
                    'body'         => $response->body(),
                    'subscription' => $subscription->id,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Payment gateway error. Please try again.',
                ], 502);
            }

            $order = $response->json();
        } catch (\Throwable $e) {
            Log::error('Razorpay exception during order creation: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Payment gateway unavailable.',
            ], 503);
        }

        // Store pending payment record.
        $payment = DB::transaction(function () use ($request, $subscription, $order, $amountPaise) {
            return Payment::create([
                'user_id'          => $request->user()->id,
                'subscription_id'  => $subscription->id,
                'gateway'          => 'razorpay',
                'gateway_order_id' => $order['id'],
                'amount'           => $amountPaise / 100,
                'currency'         => 'INR',
                'status'           => 'pending',
            ]);
        });

        return response()->json([
            'success' => true,
            'data'    => [
                'payment_id'        => $payment->id,
                'razorpay_order_id' => $order['id'],
                'amount'            => $amountPaise,
                'currency'          => 'INR',
                'razorpay_key_id'   => config('services.razorpay.key_id'),
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/payments/verify
    //
    // Body:
    //   {
    //     "razorpay_order_id":   "order_xxx",
    //     "razorpay_payment_id": "pay_xxx",
    //     "razorpay_signature":  "hmac_sha256_hex"
    //   }
    //
    // Verifies HMAC-SHA256 signature, marks payment paid, activates subscription.
    // Duplicate verification is prevented — a payment already 'paid' returns 200
    // without re-activating the subscription.
    // ─────────────────────────────────────────────────────────────────────────

    public function verify(Request $request): JsonResponse
    {
        $this->requireRazorpayConfig();

        $validated = $request->validate([
            'razorpay_order_id'   => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature'  => ['required', 'string'],
        ]);

        // ── Duplicate verification guard ──────────────────────────────────────
        // Find by order_id belonging to this user regardless of status.
        $payment = Payment::where('gateway_order_id', $validated['razorpay_order_id'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment order not found.',
            ], 404);
        }

        if ($payment->status === 'paid') {
            // Already verified — return idempotent success.
            return response()->json([
                'success' => true,
                'message' => 'Payment already verified. Subscription is active.',
                'data'    => $payment->load('subscription.plan:id,name'),
            ]);
        }

        // ── Verify HMAC-SHA256 signature ──────────────────────────────────────
        $expectedSignature = hash_hmac(
            'sha256',
            $validated['razorpay_order_id'].'|'.$validated['razorpay_payment_id'],
            config('services.razorpay.key_secret')
        );

        if (! hash_equals($expectedSignature, $validated['razorpay_signature'])) {
            Log::warning('Razorpay signature mismatch on verify', [
                'order_id'   => $validated['razorpay_order_id'],
                'payment_id' => $validated['razorpay_payment_id'],
                'user_id'    => $request->user()->id,
            ]);

            // Record failed payment attempt.
            $payment->update(['status' => 'failed']);

            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed. Invalid signature.',
            ], 422);
        }

        // ── Activate in a transaction ─────────────────────────────────────────
        DB::transaction(function () use ($payment, $validated) {
            $payment->update([
                'gateway_payment_id' => $validated['razorpay_payment_id'],
                'gateway_signature'  => $validated['razorpay_signature'],
                'status'             => 'paid',
                'paid_at'            => now(),
            ]);

            // Activate the subscription. starts_at was set correctly when it was
            // created (either now() or after active sub expires), so we just
            // flip the status flag.
            $payment->subscription->update(['status' => 'active']);
        });

        Log::info('Payment verified and subscription activated', [
            'payment_id'      => $payment->id,
            'subscription_id' => $payment->subscription_id,
            'user_id'         => $payment->user_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment verified. Subscription activated.',
            'data'    => $payment->fresh()->load('subscription.plan:id,name'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/payments/failed
    //
    // Called by Flutter when Razorpay checkout returns a failure/dismissal.
    // Records the failed/cancelled state so the subscription stays pending
    // and the user can retry payment.
    //
    // Body: { "razorpay_order_id": "order_xxx", "error_description": "..." }
    // ─────────────────────────────────────────────────────────────────────────

    public function failed(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'razorpay_order_id'   => ['required', 'string'],
            'error_description'   => ['nullable', 'string', 'max:500'],
        ]);

        $payment = Payment::where('gateway_order_id', $validated['razorpay_order_id'])
            ->where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->first();

        if (! $payment) {
            // If already marked (double call) just return success.
            return response()->json(['success' => true, 'message' => 'Payment already recorded.']);
        }

        $payment->update([
            'status'           => 'failed',
            'gateway_response' => [
                'error_description' => $validated['error_description'] ?? 'User dismissed checkout',
            ],
        ]);

        Log::info('Payment failed/cancelled recorded', [
            'payment_id' => $payment->id,
            'order_id'   => $validated['razorpay_order_id'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment failure recorded. You may retry payment.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/payments   — user's payment history
    // ─────────────────────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $payments = $request->user()
            ->payments()
            ->with('subscription.plan:id,name')
            ->orderByDesc('created_at')
            ->get([
                'id', 'subscription_id', 'gateway', 'gateway_order_id',
                'gateway_payment_id', 'amount', 'currency', 'status', 'paid_at', 'created_at',
            ]);

        return response()->json([
            'success' => true,
            'data'    => $payments,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function requireRazorpayConfig(): void
    {
        if (empty(config('services.razorpay.key_id')) || empty(config('services.razorpay.key_secret'))) {
            abort(503, 'Payment gateway is not configured. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in .env.');
        }
    }
}
