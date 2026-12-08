<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin API endpoints.
 * Protected by the 'admin' middleware (see routes/api.php).
 *
 * Admin detection: users with email ending in the ADMIN_EMAIL_DOMAIN env var,
 * OR users whose ID is in the ADMIN_USER_IDS comma-separated env var.
 * Set APP_ADMIN_IDS=1,2 in .env to designate admin users.
 */
class AdminController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/admin/stats
    // ─────────────────────────────────────────────────────────────────────────

    public function stats(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'users'                => User::count(),
                'active_subscriptions' => Subscription::active()->count(),
                'total_subscriptions'  => Subscription::count(),
                'total_payments'       => Payment::where('status', 'paid')->count(),
                'total_revenue'        => Payment::where('status', 'paid')->sum('amount'),
                'active_plans'         => Plan::active()->count(),
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/admin/users
    // ─────────────────────────────────────────────────────────────────────────

    public function users(Request $request): JsonResponse
    {
        $users = User::with(['activeSubscription.plan:id,name'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $users,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/admin/subscriptions
    // ─────────────────────────────────────────────────────────────────────────

    public function subscriptions(Request $request): JsonResponse
    {
        $subscriptions = Subscription::with(['user:id,name,phone', 'plan:id,name,price'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $subscriptions,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/admin/payments
    // ─────────────────────────────────────────────────────────────────────────

    public function payments(Request $request): JsonResponse
    {
        $payments = Payment::with(['user:id,name,phone', 'subscription.plan:id,name'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $payments,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/admin/notifications/broadcast
    //
    // Body: { "title": "...", "message": "...", "type": "info" }
    //
    // Sends a notification to all users.
    // ─────────────────────────────────────────────────────────────────────────

    public function broadcastNotification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title'   => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'type'    => ['nullable', 'string', 'in:info,warning,success,error'],
            'data'    => ['nullable', 'array'],
        ]);

        $userIds = User::pluck('id');
        $now = now();

        $rows = $userIds->map(fn ($id) => [
            'user_id'    => $id,
            'title'      => $validated['title'],
            'message'    => $validated['message'],
            'type'       => $validated['type'] ?? 'info',
            'data'       => isset($validated['data']) ? json_encode($validated['data']) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        // Chunk to avoid large IN clauses on low-RAM systems.
        foreach (array_chunk($rows, 500) as $chunk) {
            AppNotification::insert($chunk);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification sent to '.$userIds->count().' users.',
        ]);
    }
}
