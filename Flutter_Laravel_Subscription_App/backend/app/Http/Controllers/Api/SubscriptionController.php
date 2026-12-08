<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriptionController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/subscriptions   — authenticated user's subscription history
    // ─────────────────────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $subscriptions = $request->user()
            ->subscriptions()
            ->with('plan:id,name,price,duration_days')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $subscriptions,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/subscriptions/active   — current active subscription (if any)
    //
    // Returns subscription details, plan details, starts_at, expires_at,
    // status, and server current time so Flutter can sync clocks.
    // ─────────────────────────────────────────────────────────────────────────

    public function active(Request $request): JsonResponse
    {
        $subscription = $request->user()
            ->subscriptions()
            ->with('plan:id,name,price,duration_days,features')
            ->active()
            ->latest('starts_at')
            ->first();

        if (! $subscription) {
            return response()->json([
                'success'      => true,
                'data'         => null,
                'message'      => 'No active subscription.',
                'server_time'  => now()->toIso8601String(),
            ]);
        }

        return response()->json([
            'success'     => true,
            'data'        => array_merge($subscription->toArray(), [
                'expires_at'  => $subscription->ends_at?->toIso8601String(),
                'server_time' => now()->toIso8601String(),
            ]),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/subscriptions
    //
    // Body: { "plan_id": 1 }
    //
    // Creates a pending subscription.
    //
    // If the user has an existing active subscription, the new subscription
    // is scheduled to start immediately after it expires (no overlap).
    //
    // A payment must be completed via POST /api/payments/create-order then
    // POST /api/payments/verify to activate the subscription.
    // ─────────────────────────────────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ]);

        $plan = Plan::where('id', $validated['plan_id'])
            ->where('is_active', true)
            ->firstOrFail();

        // Block if there is already a pending (unpaid) subscription for this user,
        // so they cannot accumulate multiple outstanding orders.
        $hasPending = $request->user()
            ->subscriptions()
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a pending subscription awaiting payment. Complete or cancel it first.',
            ], 409);
        }

        $subscription = DB::transaction(function () use ($request, $plan) {
            // If the user has an active subscription, the new one starts after it ends.
            $activeSubscription = $request->user()
                ->subscriptions()
                ->active()
                ->latest('starts_at')
                ->first();

            $startsAt = $activeSubscription
                ? $activeSubscription->ends_at->copy()
                : now();

            $endsAt = $startsAt->copy()->addDays($plan->duration_days);

            return Subscription::create([
                'user_id'   => $request->user()->id,
                'plan_id'   => $plan->id,
                'starts_at' => $startsAt,
                'ends_at'   => $endsAt,
                'status'    => 'pending',
            ]);
        });

        $isScheduled = $subscription->starts_at->isFuture();

        return response()->json([
            'success' => true,
            'message' => $isScheduled
                ? 'Subscription scheduled. Complete payment to confirm it. It will activate after your current subscription expires.'
                : 'Subscription created. Complete payment to activate.',
            'data'    => $subscription->load('plan:id,name,price,duration_days'),
        ], 201);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/subscriptions/{subscription}/cancel
    // ─────────────────────────────────────────────────────────────────────────

    public function cancel(Request $request, Subscription $subscription): JsonResponse
    {
        // Ensure this subscription belongs to the authenticated user.
        if ($subscription->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found.',
            ], 404);
        }

        if (! in_array($subscription->status, ['active', 'pending'])) {
            return response()->json([
                'success' => false,
                'message' => 'This subscription cannot be cancelled.',
            ], 422);
        }

        $subscription->update([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled successfully.',
            'data'    => $subscription->fresh(),
        ]);
    }
}
