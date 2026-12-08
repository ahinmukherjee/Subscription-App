<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/profile   (requires auth:sanctum)
    // ─────────────────────────────────────────────────────────────────────────

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'phone' => $user->phone,
                'email' => str_ends_with((string) $user->email, '@placeholder.invalid')
                               ? null
                               : $user->email,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PUT /api/profile   (requires auth:sanctum)
    //
    // Body (all fields optional): { "name": "...", "email": "..." }
    // ─────────────────────────────────────────────────────────────────────────

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'  => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$user->id],
        ]);

        // Only update fields that were actually provided (not null-override).
        $updates = array_filter($validated, fn ($v) => ! is_null($v));

        if (! empty($updates)) {
            $user->update($updates);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile updated.',
            'data'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'phone' => $user->phone,
                'email' => str_ends_with((string) $user->email, '@placeholder.invalid')
                               ? null
                               : $user->email,
            ],
        ]);
    }
}
