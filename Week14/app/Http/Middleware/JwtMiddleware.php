<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;

/**
 * JwtMiddleware - Modul Backend & Keamanan JWT (Week 11 — Task 02: Protect API)
 *
 * Alur Pemeriksaan:
 * 1. Ambil header `Authorization: Bearer <token>`
 * 2. Jika tidak ada token       -> HTTP 401 Unauthorized {"message": "Unauthorized"}
 * 3. Jika token rusak/palsu     -> HTTP 401 Unauthorized {"message": "Token invalid"}
 * 4. Jika token valid & user ada -> Lanjutkan ke Controller API (/api/orders, /api/kiosks, /api/me)
 */
class JwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $authHeader = $request->header('Authorization', '');

        // Fallback untuk beberapa server PHP/CGI yang menaruh header di $_SERVER
        if ($authHeader === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = (string) $_SERVER['HTTP_AUTHORIZATION'];
        }
        if ($authHeader === '' && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        // Target 1: Tanpa token -> ditolak 401 Unauthorized
        if (trim($authHeader) === '' || stripos($authHeader, 'Bearer ') !== 0) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        $token = trim(substr($authHeader, 7));

        if ($token === '') {
            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        // Target 2: Token invalid / expired -> ditolak 401 Unauthorized
        $payload = JwtService::verifyToken($token);

        if ($payload === null || empty($payload['sub'])) {
            return response()->json([
                'message' => 'Token invalid',
            ], 401);
        }

        $user = User::find((int) $payload['sub']);
        if (!$user) {
            return response()->json([
                'message' => 'Token invalid',
            ], 401);
        }

        // Target 3: Token valid -> lampirkan info user & teruskan ke API Controller
        $request->attributes->set('jwt_payload', $payload);
        $request->attributes->set('jwt_user', $user);

        return $next($request);
    }
}
