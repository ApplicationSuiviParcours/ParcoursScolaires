<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NotificationService;
use App\Services\SauvegardeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SauvegarderDonnees extends Command
{
    protected $signature = 'sauvegarde:creer';

    protected $description = 'Sauvegarde la base et les fichiers, et supprime les sauvegardes trop anciennes';

    public function handle(SauvegardeService $sauvegardes, NotificationService $notifications): int
    {
        // Les copies contiennent les données des élèves : lisibles par ce compte seulement.
        umask(0077);

        try {
            $bilan = $sauvegardes->creer();
        } catch (\Throwable $e) {
            $sauvegardes->noterEchec($e->getMessage());
            Log::error('Sauvegarde : ' . $e->getMessage());
            $this->error('Sauvegarde impossible : ' . $e->getMessage());

            // Si la base elle-même est en panne, l'échec reste au moins noté dans l'état et les journaux.
            rescue(fn () => $notifications->envoyerAMultiple(User::role('super_admin')->where('is_active', true)->get(), [
                'type' => 'error', 'title' => 'Sauvegarde impossible', 'message' => mb_substr($e->getMessage(), 0, 200), 'icon' => 'warning', 'link' => route('plateforme.etablissements.index'),
            ]));

            return self::FAILURE;
        }

        $this->info("Sauvegarde faite dans {$bilan['dossier']} : base " . ceil($bilan['taille'] / 1024) . " Ko, {$bilan['fichiers']} fichier(s).");

        return self::SUCCESS;
    }
}
