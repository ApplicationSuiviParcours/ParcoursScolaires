<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson()) {
            return null;
        }

        // Session expirée : chacun revient sur sa propre page de connexion
        return $request->is('admin', 'admin/*', 'plateforme', 'plateforme/*', 'finances', 'finances/*')
            ? route('login.admin')
            : route('login.enseignant');
    }
}
