<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public static function normalizeRole(?string $role): string
    {
        $clean = strtolower(trim((string) $role));
        if (in_array($clean, ['super admin', 'super_admin', 'superadmin', 'admin'], true)) {
            return 'super_admin';
        }
        return 'operator';
    }

    public function handle(Request $request, Closure $next, ...$allowedRoles)
    {
        $user = $request->attributes->get('jwt_user');
        if (!$user) {
            return response()->json([
                'ok' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $userRole = self::normalizeRole($user->role ?? '');
        $normalizedAllowed = array_map(fn($r) => self::normalizeRole($r), $allowedRoles);

        if (!empty($normalizedAllowed) && !in_array($userRole, $normalizedAllowed, true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Akses ditolak. Fitur ini khusus untuk Super Admin.',
            ], 403);
        }

        return $next($request);
    }
}
