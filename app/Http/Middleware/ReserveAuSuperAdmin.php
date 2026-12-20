<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReserveAuSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Le rôle seul ne suffit pas : le compte ne doit appartenir à aucune école.
        abort_unless($request->user()?->estSuperAdmin(), 403);

        return $next($request);
    }
}
