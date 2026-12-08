<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/device-tokens
    //
    // Body: { "device_token": "fcm_token_string", "platform": "android" }
    //
    // Registers or refreshes a device token for push notifications.
    // ─────────────────────────────────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_token' => ['required', 'string', 'max:512'],
            'platform'     => ['nullable', 'string', 'in:android,ios,web'],
        ]);

        // Upsert: update last_used_at if the token exists; create if not.
        DeviceToken::updateOrCreate(
            ['device_token' => $validated['device_token']],
            [
                'user_id'      => $request->user()->id,
                'platform'     => $validated['platform'] ?? null,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Device token registered.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DELETE /api/device-tokens
    //
    // Body: { "device_token": "fcm_token_string" }
    //
    // Removes a device token (call on logout / uninstall).
    // ─────────────────────────────────────────────────────────────────────────

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_token' => ['required', 'string', 'max:512'],
        ]);

        $request->user()
            ->deviceTokens()
            ->where('device_token', $validated['device_token'])
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Device token removed.',
        ]);
    }
}
