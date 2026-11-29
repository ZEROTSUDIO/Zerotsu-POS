<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            abort(403, 'Akun tidak aktif atau tidak terautentikasi.');
        }

        $userRole = $user->role?->value ?? (string) $user->role;
        if (!in_array($userRole, $roles, true)) {
            abort(403, 'Akses ditolak. Halaman ini hanya untuk role: ' . implode(', ', $roles));
        }

        return $next($request);
    }
}
