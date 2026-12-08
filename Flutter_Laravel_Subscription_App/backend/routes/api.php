<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ─── Razorpay Webhook (public — no Sanctum, Razorpay signs the payload) ──────
// POST /api/webhooks/razorpay
Route::post('/webhooks/razorpay', [WebhookController::class, 'razorpay']);

// ─── Public ───────────────────────────────────────────────────────────────────

Route::prefix('auth')->group(function () {
    Route::get('/status',      [AuthController::class, 'status']);
    Route::post('/request-otp', [AuthController::class, 'requestOtp']);
    Route::post('/send-otp',    [AuthController::class, 'requestOtp']);
    Route::post('/verify-otp',  [AuthController::class, 'verifyOtp']);
});

// Public plan listing
Route::get('/plans',        [PlanController::class, 'index']);
Route::get('/plans/{plan}', [PlanController::class, 'show']);

// ─── Authenticated ────────────────────────────────────────────────────────────

Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::get('/auth/me',      [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Profile
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);

    // Legacy convenience route
    Route::get('/user', fn (Request $request) => $request->user());

    // Subscriptions
    Route::get('/subscriptions',                         [SubscriptionController::class, 'index']);
    Route::get('/subscriptions/active',                  [SubscriptionController::class, 'active']);
    Route::post('/subscriptions',                        [SubscriptionController::class, 'store']);
    Route::post('/subscriptions/{subscription}/cancel',  [SubscriptionController::class, 'cancel']);

    // Payments
    Route::get('/payments',                [PaymentController::class, 'index']);
    Route::post('/payments/create-order',  [PaymentController::class, 'createOrder']);
    Route::post('/payments/verify',        [PaymentController::class, 'verify']);
    Route::post('/payments/failed',        [PaymentController::class, 'failed']);

    // Device tokens (push notifications)
    Route::post('/device-tokens',   [DeviceTokenController::class, 'store']);
    Route::delete('/device-tokens', [DeviceTokenController::class, 'destroy']);

    // Notifications
    Route::get('/notifications',                              [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count',                 [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{notification}/read',         [NotificationController::class, 'markRead']);
    Route::post('/notifications/mark-all-read',               [NotificationController::class, 'markAllRead']);

    // ─── Admin ────────────────────────────────────────────────────────────────
    Route::middleware('admin')->prefix('admin')->group(function () {

        Route::get('/stats',         [AdminController::class, 'stats']);
        Route::get('/users',         [AdminController::class, 'users']);
        Route::get('/subscriptions', [AdminController::class, 'subscriptions']);
        Route::get('/payments',      [AdminController::class, 'payments']);
        Route::post('/notifications/broadcast', [AdminController::class, 'broadcastNotification']);

        // Plan management
        Route::post('/plans',         [PlanController::class, 'store']);
        Route::put('/plans/{plan}',   [PlanController::class, 'update']);
        Route::delete('/plans/{plan}', [PlanController::class, 'destroy']);
    });
});
