<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Inscription;
use App\Models\Reinscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Une réinscription confirmée place l'élève dans sa nouvelle classe :
 * - tout de suite si elle concerne l'année scolaire active ;
 * - sinon à l'activation de cette année, pour que l'élève garde sa classe actuelle d'ici là.
 */
class ReinscriptionService
{
    /**
     * @param  int|null  $ancienneClasseId  classe de la réinscription avant modification
     * @return bool vrai si l'élève est inscrit dans la classe de la réinscription
     */
    public function appliquer(Reinscription $reinscription, ?int $ancienneClasseId = null): bool
    {
        $annee = $reinscription->anneeScolaire;

        if ($reinscription->statut !== 'confirmee' || !$annee?->active) {
            return false;
        }

        return DB::transaction(function () use ($reinscription, $annee, $ancienneClasseId) {
            $actuelle = Inscription::actives()
                ->where('eleve_id', $reinscription->eleve_id)
                ->where('annee_scolaire_id', $annee->id)
                ->with('classe')
                ->first();

            if ($actuelle && $actuelle->classe_id === $reinscription->classe_id) {
                return true;
            }

            if ($actuelle && $actuelle->classe_id !== $ancienneClasseId) {
                throw ValidationException::withMessages([
                    'classe_id' => "Cet élève est déjà inscrit cette année dans la classe {$actuelle->classe?->nom}. Désactivez cette inscription avant de confirmer la réinscription.",
                ]);
            }

            $this->verifierCapacite($reinscription);

            if ($actuelle) {
                $actuelle->update(['classe_id' => $reinscription->classe_id]);

                return true;
            }

            // Les inscriptions des années précédentes deviennent de l'historique
            Inscription::actives()
                ->where('eleve_id', $reinscription->eleve_id)
                ->whereHas('anneeScolaire', fn ($q) => $q->where('date_debut', '<', $annee->date_debut))
                ->update(['statut' => '0']);

            Inscription::create([
                'eleve_id' => $reinscription->eleve_id,
                'classe_id' => $reinscription->classe_id,
                'annee_scolaire_id' => $annee->id,
                'date_inscription' => $reinscription->date_reinscription,
                'statut' => true,
                'est_redoublant' => (bool) $reinscription->est_redoublant,
                'observation' => 'Réinscription',
            ]);

            return true;
        });
    }

    /**
     * À l'activation d'une année, applique ses réinscriptions confirmées.
     *
     * @return string|null message pour l'administrateur
     */
    public function appliquerAnnee(AnneeScolaire $annee): ?string
    {
        $inscrits = 0;
        $refus = [];

        Reinscription::where('annee_scolaire_id', $annee->id)
            ->where('statut', 'confirmee')
            ->with(['eleve', 'anneeScolaire'])
            ->orderBy('id')
            ->each(function (Reinscription $reinscription) use (&$inscrits, &$refus) {
                try {
                    $inscrits += (int) $this->appliquer($reinscription);
                } catch (ValidationException $e) {
                    $refus[] = "{$reinscription->eleve?->prenom} {$reinscription->eleve?->nom} : {$e->getMessage()}";
                }
            });

        if (!$inscrits && !$refus) {
            return null;
        }

        $message = "$inscrits élève(s) réinscrit(s) dans leur classe.";
        if ($refus) {
            $message .= ' ' . count($refus) . ' à traiter à la main : ' . implode(' ; ', array_slice($refus, 0, 10))
                . (count($refus) > 10 ? ' ; …' : '');
        }

        return $message;
    }

    private function verifierCapacite(Reinscription $reinscription): void
    {
        $capacite = $reinscription->classe?->capacite;
        $inscrits = Inscription::actives()
            ->where('classe_id', $reinscription->classe_id)
            ->where('annee_scolaire_id', $reinscription->annee_scolaire_id)
            ->count();

        if ($capacite && $inscrits >= $capacite) {
            throw ValidationException::withMessages([
                'classe_id' => "La classe {$reinscription->classe->nom} a atteint sa capacité maximale ($capacite élèves).",
            ]);
        }
    }
}
