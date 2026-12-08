<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/plans   (public — no auth required)
    // ─────────────────────────────────────────────────────────────────────────

    public function index(): JsonResponse
    {
        $plans = Plan::active()
            ->orderBy('price')
            ->get(['id', 'name', 'description', 'price', 'duration_days', 'features']);

        return response()->json([
            'success' => true,
            'data'    => $plans,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/plans/{plan}   (public)
    // ─────────────────────────────────────────────────────────────────────────

    public function show(Plan $plan): JsonResponse
    {
        if (! $plan->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Plan not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $plan,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/admin/plans   (admin only)
    // ─────────────────────────────────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
            'price'         => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'features'      => ['nullable', 'array'],
            'features.*'    => ['string'],
            'is_active'     => ['boolean'],
        ]);

        $plan = Plan::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Plan created successfully.',
            'data'    => $plan,
        ], 201);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PUT /api/admin/plans/{plan}   (admin only)
    // ─────────────────────────────────────────────────────────────────────────

    public function update(Request $request, Plan $plan): JsonResponse
    {
        $validated = $request->validate([
            'name'          => ['sometimes', 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
            'price'         => ['sometimes', 'numeric', 'min:0'],
            'duration_days' => ['sometimes', 'integer', 'min:1'],
            'features'      => ['nullable', 'array'],
            'features.*'    => ['string'],
            'is_active'     => ['sometimes', 'boolean'],
        ]);

        $plan->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Plan updated successfully.',
            'data'    => $plan->fresh(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DELETE /api/admin/plans/{plan}   (admin only)
    // Soft-deactivates instead of hard-deleting to preserve subscription history.
    // ─────────────────────────────────────────────────────────────────────────

    public function destroy(Plan $plan): JsonResponse
    {
        $plan->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Plan deactivated successfully.',
        ]);
    }
}
