<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un compte désactivé perd l'accès aussitôt, même s'il est déjà connecté.
 * Un établissement désactivé ferme l'accès à ses utilisateurs, sans toucher à ses données.
 */
class VerifierEtablissementActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $motif = $user instanceof User ? $user->motifBlocage() : null;

        if ($motif === null) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            if ($request->is('api/logout')) {
                return $next($request);
            }

            return response()->json([
                'message' => $motif,
                'code' => $motif === User::MESSAGE_ETABLISSEMENT_DESACTIVE ? 'etablissement_desactive' : 'compte_desactive',
            ], 403);
        }

        // Chacun revient sur sa page de connexion : l'enseignant sur la sienne, le personnel sur /admin/login
        $page = $user->hasRole('enseignant') ? 'login.enseignant' : 'login.admin';

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['message' => $motif], 403)
            : redirect()->route($page)->withErrors(['credential' => $motif]);
    }
}
