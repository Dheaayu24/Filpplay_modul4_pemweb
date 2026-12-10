<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenBlacklistedException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;

class JwtMiddleware
{
    /**
     * Validate the incoming JWT token and authenticate the user.
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (! $user) {
                return response()->json([
                    'message' => 'Unauthorized. Pengguna tidak ditemukan.',
                ], 401);
            }

            auth()->shouldUse('api');
            auth('api')->setUser($user);
        } catch (TokenExpiredException) {
            return response()->json([
                'message' => 'Unauthorized. Token sudah kedaluwarsa.',
            ], 401);
        } catch (TokenBlacklistedException) {
            return response()->json([
                'message' => 'Unauthorized. Token sudah tidak berlaku karena telah logout.',
            ], 401);
        } catch (TokenInvalidException) {
            return response()->json([
                'message' => 'Unauthorized. Token tidak valid.',
            ], 401);
        } catch (JWTException) {
            return response()->json([
                'message' => 'Unauthorized. Token tidak ditemukan.',
            ], 401);
        }

        return $next($request);
    }
}
