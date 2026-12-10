<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Ensure the authenticated user possesses one of the allowed roles.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user() ?? auth('api')->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthorized. Autentikasi diperlukan.',
            ], 401);
        }

        if (! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Forbidden. Akses ini hanya diperbolehkan untuk role: ' . implode(', ', $roles) . '.',
            ], 403);
        }

        return $next($request);
    }
}
