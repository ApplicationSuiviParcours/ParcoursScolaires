<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tant que le mot de passe est provisoire, seule la page de changement est accessible.
 */
class ExigerMotDePasseDefinitif
{
    public function handle(Request $request, Closure $next): Response
    {
        // L'élève n'a pas de mot de passe : il se connecte avec sa carte ou sa date de naissance
        if (!$request->user()?->must_change_password || $request->user()->hasRole('eleve')
            || $request->routeIs('profile.password', 'profile.password.update', 'logout')
            || $request->is('api/user', 'api/logout', 'api/change-password')) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Vous devez changer votre mot de passe provisoire.',
                'code' => 'password_change_required',
            ], 403);
        }

        return redirect()->route('profile.password');
    }
}
