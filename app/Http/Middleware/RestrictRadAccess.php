<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictRadAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if ($request->routeIs('rad.*')) {
            abort_unless($user->isRadOperator() || $user->isSuperAdmin() || $user->isAdminBappeda(), 403);
            abort_if($user->isRadOperator() && ! $user->rad_opd_id, 403, 'Akun RAD belum terhubung ke OPD.');
        }

        if ($user->isRadOperator() && ! $request->routeIs('rad.*', 'logout')) {
            if ($request->routeIs('landing', 'dashboard')) {
                return redirect()->route('rad.index');
            }
            abort(403, 'Akun ini khusus untuk RAD PGBPSDL.');
        }

        return $next($request);
    }
}
