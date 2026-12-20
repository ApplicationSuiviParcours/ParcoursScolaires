<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // Dernier rempart (configuration en cache, variables du serveur) : les tests vident la base.
        $base = $app['config']->get('database.connections.' . $app['config']->get('database.default'));

        if (($base['driver'] ?? null) !== 'sqlite' || ($base['database'] ?? null) !== ':memory:') {
            throw new \RuntimeException('Tests interrompus : ils effaceraient la base « ' . ($base['database'] ?? '?') . ' ». Lancez « php artisan config:clear » et vérifiez phpunit.xml.');
        }

        return $app;
    }
}
