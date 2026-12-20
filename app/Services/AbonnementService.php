<?php

namespace App\Services;

use App\Models\Abonnement;
use App\Models\Etablissement;
use App\Models\Formule;
use App\Models\Inscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Situation d'une école vis-à-vis de la plateforme.
 *
 * libre : aucun abonnement, aucune limite ; actif ; bientot : se termine bientôt ;
 * tolerance : terminé, tout fonctionne encore ; expire : lecture seule.
 */
class AbonnementService
{
    public const ETATS = ['libre' => 'Sans abonnement', 'a_venir' => 'À venir', 'actif' => 'Actif', 'bientot' => 'Se termine bientôt', 'tolerance' => 'Terminé, en tolérance', 'expire' => 'Terminé, lecture seule'];

    /** @return array{etat: string, fin: ?Carbon, jours: ?int, blocage: ?Carbon, max_eleves: ?int, formule: ?string} */
    public function situation(int $etablissementId): array
    {
        $periodes = Abonnement::withoutGlobalScopes()->valides()->where('etablissement_id', $etablissementId)->orderBy('debut')->get();

        return $this->calculer($periodes);
    }

    /** @return array<int, array> situation par école, en une seule requête */
    public function situations(iterable $etablissementIds): array
    {
        $periodes = Abonnement::withoutGlobalScopes()->valides()->whereIn('etablissement_id', collect($etablissementIds))->orderBy('debut')->get()->groupBy('etablissement_id');

        return collect($etablissementIds)->mapWithKeys(fn ($id) => [$id => $this->calculer($periodes->get($id, collect()))])->all();
    }

    private function calculer($periodes): array
    {
        if ($periodes->isEmpty()) {
            return ['etat' => 'libre', 'fin' => null, 'jours' => null, 'blocage' => null, 'max_eleves' => null, 'formule' => null];
        }

        $jour = today();
        $courante = $periodes->last(fn (Abonnement $a) => $a->debut->lte($jour) && $a->fin->gte($jour));

        // Deux périodes qui se suivent comptent comme une seule ; un trou compte comme une fin.
        $reference = $courante ?? $periodes->last(fn (Abonnement $a) => $a->fin->lt($jour));

        if (!$reference) {
            $reference = $periodes->first();

            return ['etat' => 'a_venir', 'fin' => $reference->fin, 'jours' => null, 'blocage' => null, 'max_eleves' => null, 'formule' => $reference->formule_nom];
        }

        $fin = $reference->fin;

        foreach ($periodes as $p) {
            if ($p->debut->lte($fin->copy()->addDay()) && $p->fin->gt($fin)) {
                $fin = $p->fin;
            }
        }

        $jours = (int) $jour->diffInDays($fin, false);
        $blocage = $fin->copy()->addDays(config('abonnement.tolerance_jours') + 1);

        return [
            'etat' => match (true) {
                $jours < 0 && $jour->gte($blocage) => 'expire',
                $jours < 0 => 'tolerance',
                $jours <= config('abonnement.alerte_jours') => 'bientot',
                default => 'actif',
            },
            'fin' => $fin, 'jours' => $jours, 'blocage' => $blocage, 'max_eleves' => $reference->max_eleves, 'formule' => $reference->formule_nom,
        ];
    }

    public function souscrire(Etablissement $etablissement, Formule $formule, array $donnees, User $par): Abonnement
    {
        $debut = Carbon::parse($donnees['debut']);
        $fin = $debut->copy()->addMonthsNoOverflow($formule->duree_mois)->subDay();

        $chevauche = Abonnement::withoutGlobalScopes()->valides()->where('etablissement_id', $etablissement->id)
            ->whereDate('debut', '<=', $fin)->whereDate('fin', '>=', $debut)->exists();

        if ($chevauche) {
            throw ValidationException::withMessages(['debut' => 'Cette école a déjà un abonnement sur ces dates.'])->errorBag('abonnement');
        }

        return Abonnement::create([
            'etablissement_id' => $etablissement->id, 'formule_id' => $formule->id, 'formule_nom' => $formule->nom, 'max_eleves' => $formule->max_eleves,
            'montant' => (int) $donnees['montant'], 'debut' => $debut, 'fin' => $fin, 'mode' => $donnees['mode'], 'reference' => $donnees['reference'] ?? null, 'enregistre_par' => $par->name,
        ]);
    }

    /** Refuse un élève de plus que ce que prévoit la formule. Les élèves déjà inscrits ne sont jamais touchés. */
    public function verifierPlace(int $etablissementId, int $anneeId): void
    {
        $max = $this->situation($etablissementId)['max_eleves'];

        if ($max !== null && Inscription::withoutGlobalScopes()->actives()->where('annee_scolaire_id', $anneeId)->distinct()->count('eleve_id') >= $max) {
            throw ValidationException::withMessages([
                'eleve_id' => "Votre abonnement est limité à $max élèves inscrits. Contactez GEST'PARC pour changer de formule.",
            ]);
        }
    }
}
