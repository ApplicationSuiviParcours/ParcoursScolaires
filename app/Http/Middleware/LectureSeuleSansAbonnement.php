<?php

namespace App\Http\Middleware;

use App\Services\AbonnementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Abonnement terminé depuis plus longtemps que la tolérance : l'école consulte et exporte
 * toutes ses données, mais n'enregistre plus rien.
 */
class LectureSeuleSansAbonnement
{
    private const TOUJOURS_PERMIS = ['logout', 'login', 'password*', 'profile/password*', 'api/logout', 'api/login', 'api/change-password', 'notifications*', 'api/notifications*'];

    public function __construct(private AbonnementService $abonnements)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $ecole = $request->user()?->etablissement_id;

        if (!$ecole || $request->isMethodSafe() || $request->is(...self::TOUJOURS_PERMIS) || $request->routeIs('profile.password.update')
            || $this->abonnements->situation((int) $ecole)['etat'] !== 'expire') {
            return $next($request);
        }

        $message = 'L\'abonnement de l\'école est terminé : vous pouvez tout consulter, mais rien ne peut être enregistré avant son renouvellement.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message, 'code' => 'abonnement_expire'], 403);
        }

        return back()->withInput($request->except(['password', 'password_confirmation', 'current_password']))->with('error', $message);
    }
}
