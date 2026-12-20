<?php

namespace App\Services;

use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\FraisEleve;
use App\Models\Paiement;
use App\Models\PaiementAffectation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EncaissementService
{
    public function __construct(private FraisService $frais)
    {
    }

    /**
     * @param  array{montant: int, date_paiement: string, mode: string, reference?: ?string, payeur?: ?string, observation?: ?string, cle_saisie?: ?string}  $donnees
     */
    public function encaisser(Eleve $eleve, int $anneeId, array $donnees, User $caissier, bool $avanceAcceptee = false): Paiement
    {
        return DB::transaction(function () use ($eleve, $anneeId, $donnees, $caissier, $avanceAcceptee) {
            // Un seul encaissement à la fois par école : numéros de reçu sans trou ni doublon.
            Etablissement::query()->whereKey($eleve->etablissement_id)->lockForUpdate()->first();

            // Le même formulaire envoyé deux fois ne crée qu'un paiement.
            if (!empty($donnees['cle_saisie']) && $deja = Paiement::query()->where('cle_saisie', $donnees['cle_saisie'])->first()) {
                return $deja;
            }

            $reste = $this->reste($eleve->id, $anneeId);

            if ($donnees['montant'] > $reste && !$avanceAcceptee) {
                throw ValidationException::withMessages([
                    'montant' => 'Le montant dépasse le reste dû (' . Etablissement::courant()->montant($reste) . '). Cochez « Accepter une avance » si c\'est voulu.',
                ]);
            }

            $exercice = (int) now()->format('Y');
            $sequence = 1 + (int) Paiement::query()->where('etablissement_id', $eleve->etablissement_id)->where('exercice', $exercice)->max('sequence');

            $paiement = new Paiement([
                'eleve_id' => $eleve->id,
                'annee_scolaire_id' => $anneeId,
                'exercice' => $exercice,
                'sequence' => $sequence,
                'numero' => sprintf('REC-%d-%06d', $exercice, $sequence),
                'user_id' => $caissier->id,
                'caissier' => $caissier->name,
            ] + $donnees);
            $paiement->etablissement_id = $eleve->etablissement_id;
            $paiement->save();

            $this->frais->repartir($eleve->id, $anneeId);

            $detail = $paiement->affectations()->with('frais')->get()
                ->map(fn ($a) => ['libelle' => $a->frais->libelle, 'montant' => $a->montant])->all();
            $avance = $paiement->montant - array_sum(array_column($detail, 'montant'));

            if ($avance > 0) {
                $detail[] = ['libelle' => 'Avance', 'montant' => $avance];
            }

            $paiement->update(['detail' => $detail, 'reste_apres' => $this->reste($eleve->id, $anneeId)]);

            return $paiement;
        });
    }

    public function annuler(Paiement $paiement, string $motif, User $par): void
    {
        DB::transaction(function () use ($paiement, $motif, $par) {
            Etablissement::query()->whereKey($paiement->etablissement_id)->lockForUpdate()->first();
            $paiement = Paiement::query()->lockForUpdate()->findOrFail($paiement->id);

            if ($paiement->estAnnule()) {
                throw ValidationException::withMessages(['motif' => 'Ce paiement est déjà annulé.']);
            }

            $paiement->update(['statut' => 'annule', 'annule_par' => $par->name, 'annule_le' => now(), 'motif_annulation' => $motif]);

            // Les versements restants couvrent de nouveau les tranches en commençant par la plus ancienne.
            PaiementAffectation::query()->whereIn('paiement_id', Paiement::query()->where('eleve_id', $paiement->eleve_id)
                ->where('annee_scolaire_id', $paiement->annee_scolaire_id)->select('id'))->delete();
            $this->frais->repartir((int) $paiement->eleve_id, (int) $paiement->annee_scolaire_id);
        });
    }

    private function reste(int $eleveId, int $anneeId): int
    {
        return (int) FraisEleve::query()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $anneeId)
            ->sum(DB::raw('montant_net - montant_paye'));
    }
}
