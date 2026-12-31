<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $authHeader = $request->header('Authorization', '');

        if ($authHeader === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = (string) $_SERVER['HTTP_AUTHORIZATION'];
        }
        if ($authHeader === '' && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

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

        $request->attributes->set('jwt_payload', $payload);
        $request->attributes->set('jwt_user', $user);

        return $next($request);
    }
}
