<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware role check untuk API (kembalikan JSON, bukan redirect).
 * Penggunaan: 'role.api:admin' atau 'role.api:admin,pimpinan'
 */
class CheckRoleApi
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!in_array($user->role, $roles)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Role Anda: ' . $user->role,
            ], 403);
        }

        return $next($request);
    }
}
