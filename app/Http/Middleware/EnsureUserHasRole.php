<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || ! $user->is_active) {
            abort(403, 'Akses ditolak. Akun tidak aktif atau belum terautentikasi.');
        }

        if ($user->hasRole('admin')) {
            return $next($request);
        }

        if (! empty($roles) && ! $user->hasRole($roles)) {
            abort(403, 'Role Anda tidak memiliki izin untuk mengakses modul ini.');
        }

        return $next($request);
    }
}
