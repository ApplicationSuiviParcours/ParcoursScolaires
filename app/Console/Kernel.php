<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('cours:notifier')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('abonnements:rappeler')->dailyAt('07:30')->withoutOverlapping();
        $schedule->command('sauvegarde:creer')->dailyAt('02:00')->withoutOverlapping();
        // Vide la file des e-mails de relance, puis s'arrête : pas de programme à laisser tourner sur le serveur.
        $schedule->command('queue:work database --stop-when-empty --max-time=240 --tries=3 --backoff=300')->everyMinute()->withoutOverlapping(10)->runInBackground();
        $schedule->command('paiements:relancer')->dailyAt('08:00')->withoutOverlapping();
        // Supprime les connexions mobiles expirées depuis plus de 24 h
        $schedule->command('sanctum:prune-expired --hours=24')->dailyAt('03:00');
        // Supprime les demandes de démo de plus de trois ans (politique de confidentialité)
        $schedule->command('model:prune', ['--model' => [\App\Models\DemandeDemo::class]])->dailyAt('03:15');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
