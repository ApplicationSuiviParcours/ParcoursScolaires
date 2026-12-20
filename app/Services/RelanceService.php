<?php

namespace App\Services;

use App\Mail\RelancePaiement;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\FraisEleve;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Prévient les parents des tranches en retard, dans l'application et par e-mail. */
class RelanceService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    /**
     * @param  Builder  $retards  tranches en retard à signaler
     * @return array{eleves: int, parents: int, sans_parent: int}
     */
    public function relancer(Builder $retards): array
    {
        $bilan = ['eleves' => 0, 'parents' => 0, 'sans_parent' => 0];
        $ecole = Etablissement::courant();

        foreach ($retards->orderBy('date_limite')->get()->groupBy('eleve_id') as $eleveId => $frais) {
            $eleve = Eleve::query()->with('parents.user')->find($eleveId);
            $comptes = $eleve?->parents->pluck('user')->filter(fn ($u) => $u?->is_active) ?? collect();

            if ($comptes->isEmpty()) {
                $bilan['sans_parent']++;
                continue;
            }

            $total = $ecole->montant($frais->sum('reste'));

            foreach ($comptes as $compte) {
                $this->notifications->envoyer($compte, [
                    'type' => 'warning',
                    'title' => 'Paiement en retard',
                    'message' => "$total restent à régler pour $eleve->prenom $eleve->nom : " . $frais->pluck('libelle')->implode(', ') . '.',
                    'icon' => 'warning',
                    'link' => route('parent.enfant.paiements', $eleve->id),
                ]);

                if ($compte->email) {
                    try {
                        Mail::to($compte->email)->queue(new RelancePaiement($ecole, $eleve, $frais));
                    } catch (\Throwable $e) {
                        // La notification est déjà dans l'application ; un serveur d'e-mail en panne n'arrête pas les relances.
                        Log::warning('Relance par e-mail impossible : ' . $e->getMessage());
                    }
                }

                $bilan['parents']++;
            }

            FraisEleve::query()->whereKey($frais->pluck('id'))->update(['relance_le' => today()->toDateString()]);
            $bilan['eleves']++;
        }

        return $bilan;
    }
}
