<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un établissement désactivé ferme l'accès à ses utilisateurs, sans toucher à ses données.
 */
class VerifierEtablissementActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user instanceof User || !$user->etablissementDesactive()) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            if ($request->is('api/logout')) {
                return $next($request);
            }

            return response()->json([
                'message' => User::MESSAGE_ETABLISSEMENT_DESACTIVE,
                'code' => 'etablissement_desactive',
            ], 403);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['message' => User::MESSAGE_ETABLISSEMENT_DESACTIVE], 403)
            : redirect()->route('login')->withErrors(['credential' => User::MESSAGE_ETABLISSEMENT_DESACTIVE]);
    }
}
