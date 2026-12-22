<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le site web sert au super administrateur, à l'administration, au comptable et à l'enseignant.
 * Un élève ou un parent encore connecté sur le site est déconnecté et dirigé vers l'application mobile.
 */
class ReserverWebAuPersonnel
{
    public const MESSAGE = "L'espace élève et parent se trouve dans l'application mobile GEST'PARC. Connectez-vous depuis votre téléphone avec le même matricule et le même mot de passe.";

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->reserveAuMobile()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('application-mobile');
    }
}
