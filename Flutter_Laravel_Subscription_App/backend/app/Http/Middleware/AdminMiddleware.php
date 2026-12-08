<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts access to admin routes.
 *
 * A user is an admin if their numeric ID appears in the
 * APP_ADMIN_IDS environment variable (comma-separated).
 *
 * Example .env entry:
 *   APP_ADMIN_IDS=1,2
 */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $adminIds = config('app.admin_ids', []);

        if (! in_array($user->id, $adminIds, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Admin access only.',
            ], 403);
        }

        return $next($request);
    }
}
