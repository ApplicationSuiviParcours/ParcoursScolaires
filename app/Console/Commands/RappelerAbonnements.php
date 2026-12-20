<?php

namespace App\Console\Commands;

use App\Models\Etablissement;
use App\Models\User;
use App\Services\AbonnementService;
use App\Services\NotificationService;
use App\Support\EtablissementCourant;
use Illuminate\Console\Command;

class RappelerAbonnements extends Command
{
    protected $signature = 'abonnements:rappeler';

    protected $description = 'Prévient les administrateurs des écoles dont l\'abonnement se termine';

    public function handle(AbonnementService $abonnements, NotificationService $notifications, EtablissementCourant $courant): int
    {
        $ecoles = Etablissement::query()->where('actif', true)->get();

        foreach ($abonnements->situations($ecoles->pluck('id')) as $id => $s) {
            // -1 : premier jour après la fin
            if (!in_array($s['jours'], [...config('abonnement.rappels'), -1], true)) {
                continue;
            }

            $message = $s['jours'] >= 0
                ? "L'abonnement de l'école se termine le {$s['fin']->format('d/m/Y')}. Contactez GEST'PARC pour le renouveler."
                : "L'abonnement de l'école est terminé. L'enregistrement sera bloqué à partir du {$s['blocage']->format('d/m/Y')}.";

            $courant->pour($id, fn () => $notifications->envoyerAMultiple(
                User::role('administrateur')->where('etablissement_id', $id)->where('is_active', true)->get(),
                ['type' => 'warning', 'title' => 'Abonnement GEST\'PARC', 'message' => $message, 'icon' => 'warning', 'link' => route('admin.etablissement.edit')]
            ));
        }

        return self::SUCCESS;
    }
}
