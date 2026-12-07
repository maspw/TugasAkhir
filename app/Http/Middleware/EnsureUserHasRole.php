<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Batasi akses route berdasarkan role pengguna aktif.
     * Penggunaan: ->middleware('role:admin,staff_aset,teknisi')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->is_active && in_array($user->role, $roles, true),
            403
        );

        return $next($request);
    }
}
