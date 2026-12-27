<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protections envoyées au navigateur avec chaque réponse :
 * - le site ne peut pas être affiché dans la page d'un autre site (piège au clic) ;
 * - le navigateur ne devine pas le type d'un fichier (un faux PDF ne devient pas un script) ;
 * - l'adresse complète des pages n'est pas transmise aux sites extérieurs ;
 * - caméra, micro et position sont refusés ;
 * - en https, le navigateur refuse ensuite toute connexion non chiffrée pendant un an.
 */
class EntetesDeSecurite
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $entetes = $response->headers;
        $entetes->set('X-Frame-Options', 'SAMEORIGIN', false);
        $entetes->set('Content-Security-Policy', "frame-ancestors 'self'", false);
        $entetes->set('X-Content-Type-Options', 'nosniff', false);
        $entetes->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $entetes->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()', false);

        if ($request->isSecure()) {
            $entetes->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        return $response;
    }
}
