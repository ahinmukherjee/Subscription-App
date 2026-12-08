<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Otp;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private readonly SmsService $sms) {}

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/auth/status
    // ─────────────────────────────────────────────────────────────────────────

    public function status(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Authentication API is working.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/auth/request-otp
    //
    // Body: { "phone": "9XXXXXXXXX" }
    //
    // Throttle: 3 requests per phone per 10 minutes.
    // ─────────────────────────────────────────────────────────────────────────

    public function requestOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/', 'max:20'],
        ]);

        $phone = $validated['phone'];

        // ── Rate limiting: 3 attempts per phone per 10 min ──────────────────
        $limiterKey = 'otp-request:'.$phone;

        if (RateLimiter::tooManyAttempts($limiterKey, 3)) {
            $seconds = RateLimiter::availableIn($limiterKey);

            return response()->json([
                'success' => false,
                'message' => "Too many OTP requests. Please wait {$seconds} seconds.",
            ], 429);
        }

        RateLimiter::hit($limiterKey, 600); // 10-minute window

        // ── Generate and store OTP ───────────────────────────────────────────
        $otp = (string) random_int(100000, 999999);

        Otp::create([
            'phone'      => $phone,
            'otp_hash'   => Hash::make($otp),
            'expires_at' => now()->addMinutes(5),
            'verified_at'=> null,
            'attempts'   => 0,
        ]);

        // ── Send SMS (logs locally if Fast2SMS not configured) ───────────────
        $sent = $this->sms->sendOtp($phone, $otp);

        // Never return the OTP in the response.
        return response()->json([
            'success' => true,
            'message' => $sent
                ? 'OTP sent successfully.'
                : 'OTP generated. SMS delivery is pending configuration — check server logs in development.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/auth/verify-otp
    //
    // Body: { "phone": "9XXXXXXXXX", "otp": "123456" }
    //
    // On success: creates or retrieves user, returns Sanctum token.
    // ─────────────────────────────────────────────────────────────────────────

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/', 'max:20'],
            'otp'   => ['required', 'string', 'digits:6'],
        ]);

        $phone = $validated['phone'];
        $code  = $validated['otp'];

        // ── Rate limiting: 10 verify attempts per phone per 15 min ──────────
        $limiterKey = 'otp-verify:'.$phone;

        if (RateLimiter::tooManyAttempts($limiterKey, 10)) {
            $seconds = RateLimiter::availableIn($limiterKey);

            return response()->json([
                'success' => false,
                'message' => "Too many attempts. Please wait {$seconds} seconds.",
            ], 429);
        }

        // ── Find the most recent unused, unexpired OTP for this phone ────────
        $otpRecord = Otp::where('phone', $phone)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', 5)
            ->latest()
            ->first();

        if (! $otpRecord) {
            RateLimiter::hit($limiterKey, 900);

            return response()->json([
                'success' => false,
                'message' => 'No valid OTP found. Please request a new one.',
            ], 422);
        }

        // ── Increment attempt count before checking hash ─────────────────────
        $otpRecord->increment('attempts');

        if (! Hash::check($code, $otpRecord->otp_hash)) {
            RateLimiter::hit($limiterKey, 900);

            $remaining = 5 - $otpRecord->fresh()->attempts;

            return response()->json([
                'success' => false,
                'message' => $remaining > 0
                    ? "Incorrect OTP. {$remaining} attempt(s) remaining."
                    : 'OTP locked after too many wrong attempts. Please request a new one.',
            ], 422);
        }

        // ── Mark OTP as verified (prevent reuse) ─────────────────────────────
        $otpRecord->update(['verified_at' => now()]);
        RateLimiter::clear($limiterKey);

        // ── Create or retrieve user ───────────────────────────────────────────
        $user = DB::transaction(function () use ($phone) {
            // First try to find by phone (returning user).
            $user = User::where('phone', $phone)->first();

            if (! $user) {
                // New user: phone-only registration.
                // name/email/password are required by the schema but not
                // available yet — we use safe placeholder values.
                // The user can complete their profile later.
                $user = User::create([
                    'name'     => 'User_'.Str::random(8),
                    'email'    => 'phone_'.$phone.'@placeholder.invalid',
                    'password' => Hash::make(Str::random(32)), // random, unusable
                    'phone'    => $phone,
                ]);
            }

            return $user;
        });

        // ── Issue Sanctum token ───────────────────────────────────────────────
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully.',
            'data'    => [
                'token'      => $token,
                'token_type' => 'Bearer',
                'user'       => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'phone' => $user->phone,
                    'email' => str_ends_with($user->email, '@placeholder.invalid')
                                   ? null
                                   : $user->email,
                ],
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/auth/logout      (requires auth:sanctum)
    // ─────────────────────────────────────────────────────────────────────────

    public function logout(Request $request): JsonResponse
    {
        // Revoke only the token that was used for this request.
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/auth/me           (requires auth:sanctum)
    // ─────────────────────────────────────────────────────────────────────────

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data'    => [
                'id'           => $user->id,
                'name'         => $user->name,
                'phone'        => $user->phone,
                'email'        => str_ends_with((string) $user->email, '@placeholder.invalid')
                                      ? null
                                      : $user->email,
                'created_at'   => $user->created_at,
            ],
        ]);
    }
}
