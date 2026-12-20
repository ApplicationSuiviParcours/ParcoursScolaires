<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\FraisEleve;
use App\Models\GrilleTarifaire;
use App\Models\Inscription;
use App\Models\Paiement;
use App\Models\PaiementAffectation;
use App\Models\TypeFrais;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ce que doit chaque élève.
 *
 * Les sommes dues suivent toujours la grille de la classe de l'élève. Si la grille ou la
 * classe change, les versements déjà reçus sont répartis de nouveau : rien n'est perdu,
 * et ce qui dépasse devient une avance.
 */
class FraisService
{
    /** Met à jour les frais d'un élève inscrit. Sans risque si elle est appelée plusieurs fois. */
    public function synchroniserInscription(Inscription $inscription): void
    {
        if (!$inscription->estActive() || !($classe = $inscription->classe)) {
            return;
        }

        $grilles = GrilleTarifaire::query()
            ->where('etablissement_id', $classe->etablissement_id)
            ->where('annee_scolaire_id', $inscription->annee_scolaire_id)
            ->with(['echeances', 'typeFrais'])->get();

        $this->synchroniser((int) $inscription->eleve_id, (int) $inscription->annee_scolaire_id, $classe, $grilles);
    }

    /** Applique une grille nouvelle ou modifiée à tous les élèves inscrits concernés. */
    public function synchroniserType(int $typeFraisId, int $anneeId): int
    {
        $grilles = GrilleTarifaire::query()->where('annee_scolaire_id', $anneeId)->where('type_frais_id', $typeFraisId)
            ->with(['echeances', 'typeFrais'])->get();
        $nombre = 0;

        Inscription::query()->actives()->where('annee_scolaire_id', $anneeId)->with('classe')->orderBy('id')
            ->chunkById(200, function (Collection $inscriptions) use ($grilles, $anneeId, $typeFraisId, &$nombre) {
                foreach ($inscriptions as $inscription) {
                    if ($inscription->classe) {
                        $nombre += (int) $this->synchroniser((int) $inscription->eleve_id, $anneeId, $inscription->classe, $grilles, $typeFraisId);
                    }
                }
            });

        return $nombre;
    }

    /**
     * @param  Collection<int, GrilleTarifaire>  $grilles
     * @return bool vrai si les frais de l'élève ont changé
     */
    private function synchroniser(int $eleveId, int $anneeId, Classe $classe, Collection $grilles, ?int $seulementType = null): bool
    {
        $existants = FraisEleve::query()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $anneeId)
            ->where('ponctuel', false)
            ->when($seulementType, fn ($q) => $q->where('type_frais_id', $seulementType))
            ->orderBy('date_limite')->orderBy('id')->get()->groupBy('type_frais_id');

        $applicables = $grilles->groupBy('type_frais_id')
            ->map(fn (Collection $g) => $g->filter(fn ($x) => $x->precisionPour($classe) > 0)->sortByDesc(fn ($x) => $x->precisionPour($classe))->first())
            ->filter();

        $aFaire = [];

        foreach ($existants->keys()->merge($applicables->keys())->unique() as $typeId) {
            $grille = $applicables->get($typeId);
            $actuels = $existants->get($typeId, collect());

            // Un frais facultatif ou retiré du catalogue ne s'ajoute pas tout seul.
            if ($actuels->isEmpty() && (!$grille || !$grille->typeFrais?->obligatoire || !$grille->typeFrais->actif)) {
                continue;
            }

            if (!$this->identiques($actuels, $grille)) {
                $aFaire[] = [$typeId, $actuels, $grille];
            }
        }

        if (!$aFaire) {
            return false;
        }

        DB::transaction(function () use ($aFaire, $eleveId, $anneeId) {
            foreach ($aFaire as [$typeId, $actuels, $grille]) {
                $this->remplacer($eleveId, $anneeId, $typeId, $actuels, $grille);
            }

            $this->repartir($eleveId, $anneeId);
        });

        return true;
    }

    private function identiques(Collection $actuels, ?GrilleTarifaire $grille): bool
    {
        $decrire = fn ($x, $id) => [$id, $x->montant, $x->date_limite->toDateString()];

        return $actuels->map(fn (FraisEleve $f) => $decrire($f, (int) $f->echeance_id))->sort()->values()->all()
            === ($grille?->echeances ?? collect())->map(fn ($e) => $decrire($e, (int) $e->id))->sort()->values()->all();
    }

    private function remplacer(int $eleveId, int $anneeId, int $typeId, Collection $actuels, ?GrilleTarifaire $grille): void
    {
        // La réduction accordée suit l'élève dans son nouveau tarif, dans la même proportion.
        $total = $actuels->sum('montant');
        $taux = $total > 0 ? $actuels->sum('reduction') / $total : 0;
        $reduit = $actuels->first(fn (FraisEleve $f) => $f->reduction > 0);

        PaiementAffectation::query()->whereIn('frais_eleve_id', $actuels->pluck('id'))->delete();
        FraisEleve::query()->whereKey($actuels->pluck('id'))->delete();

        foreach ($grille?->echeances ?? [] as $echeance) {
            FraisEleve::create([
                'eleve_id' => $eleveId,
                'annee_scolaire_id' => $anneeId,
                'type_frais_id' => $typeId,
                'echeance_id' => $echeance->id,
                'libelle' => $grille->echeances->count() > 1 ? "{$grille->typeFrais->nom} - $echeance->libelle" : $grille->typeFrais->nom,
                'montant' => $echeance->montant,
                'reduction' => (int) round($echeance->montant * $taux),
                'motif_reduction' => $reduit?->motif_reduction,
                'reduction_par' => $reduit?->reduction_par,
                'date_limite' => $echeance->date_limite,
            ]);
        }
    }

    /** Ajoute un frais facultatif (cantine, transport…) à un élève. */
    public function souscrire(Eleve $eleve, TypeFrais $type, Inscription $inscription): void
    {
        $grille = GrilleTarifaire::query()->where('annee_scolaire_id', $inscription->annee_scolaire_id)->where('type_frais_id', $type->id)
            ->with(['echeances', 'typeFrais'])->get()
            ->filter(fn ($g) => $g->precisionPour($inscription->classe) > 0)
            ->sortByDesc(fn ($g) => $g->precisionPour($inscription->classe))->first();

        if (!$grille) {
            throw ValidationException::withMessages(['type_frais_id' => "Aucun tarif « $type->nom » n'est défini pour la classe de cet élève."]);
        }

        if (FraisEleve::query()->where('eleve_id', $eleve->id)->where('annee_scolaire_id', $inscription->annee_scolaire_id)
            ->where('type_frais_id', $type->id)->where('ponctuel', false)->exists()) {
            throw ValidationException::withMessages(['type_frais_id' => "L'élève a déjà le frais « $type->nom » cette année."]);
        }

        DB::transaction(function () use ($eleve, $inscription, $type, $grille) {
            $this->remplacer($eleve->id, (int) $inscription->annee_scolaire_id, $type->id, collect(), $grille);
            $this->repartir($eleve->id, (int) $inscription->annee_scolaire_id);
        });
    }

    /** Frais propre à un seul élève : matériel abîmé, document à refaire… */
    public function ajouterPonctuel(Eleve $eleve, int $anneeId, TypeFrais $type, string $libelle, int $montant, string $dateLimite): void
    {
        DB::transaction(function () use ($eleve, $anneeId, $type, $libelle, $montant, $dateLimite) {
            FraisEleve::create([
                'eleve_id' => $eleve->id, 'annee_scolaire_id' => $anneeId, 'type_frais_id' => $type->id, 'ponctuel' => true,
                'libelle' => $libelle, 'montant' => $montant, 'date_limite' => $dateLimite,
            ]);
            $this->repartir($eleve->id, $anneeId);
        });
    }

    /** L'inscription a été supprimée : ses frais disparaissent si aucun versement n'a été reçu. */
    public function oublierInscription(int $eleveId, int $anneeId): void
    {
        $encoreInscrit = Inscription::query()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $anneeId)->exists();

        if (!$encoreInscrit && !Paiement::query()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $anneeId)->exists()) {
            FraisEleve::query()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $anneeId)->delete();
        }
    }

    /** Retire un frais facultatif ou ponctuel tant que rien n'a été versé dessus. */
    public function retirer(FraisEleve $frais): void
    {
        $groupe = $frais->ponctuel
            ? FraisEleve::query()->whereKey($frais->id)->get()
            : FraisEleve::query()->where('eleve_id', $frais->eleve_id)->where('annee_scolaire_id', $frais->annee_scolaire_id)
                ->where('type_frais_id', $frais->type_frais_id)->where('ponctuel', false)->get();

        if (!$frais->ponctuel && $frais->typeFrais->obligatoire) {
            throw ValidationException::withMessages(['frais' => 'Ce frais est obligatoire : accordez plutôt une exonération.']);
        }

        if ($groupe->sum('montant_paye') > 0) {
            throw ValidationException::withMessages(['frais' => 'Un versement a déjà été reçu pour ce frais : il ne peut plus être retiré.']);
        }

        FraisEleve::query()->whereKey($groupe->pluck('id'))->delete();
    }

    public function reduire(FraisEleve $frais, int $reduction, ?string $motif, string $par): void
    {
        DB::transaction(function () use ($frais, $reduction, $motif, $par) {
            $frais = FraisEleve::query()->lockForUpdate()->findOrFail($frais->id);

            if ($reduction > $frais->montant) {
                throw ValidationException::withMessages(['reduction' => 'La réduction dépasse le montant du frais.']);
            }

            $frais->update([
                'reduction' => $reduction,
                'motif_reduction' => $reduction ? $motif : null,
                'reduction_par' => $reduction ? $par : null,
            ]);

            // Ce qui était déjà versé au-delà du nouveau montant est reporté sur les autres tranches.
            if ($frais->montant_paye > $frais->montant_net) {
                PaiementAffectation::query()->where('frais_eleve_id', $frais->id)->delete();
            }

            $this->repartir((int) $frais->eleve_id, (int) $frais->annee_scolaire_id);
        });
    }

    /**
     * Affecte les sommes reçues et pas encore utilisées aux tranches les plus anciennes,
     * puis remet à jour le montant payé de chaque tranche. Toujours dans une transaction.
     */
    public function repartir(int $eleveId, int $anneeId): void
    {
        $frais = FraisEleve::query()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $anneeId)
            ->orderBy('date_limite')->orderBy('id')->lockForUpdate()->get();

        $paiements = Paiement::query()->valides()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $anneeId)
            ->withSum('affectations', 'montant')->orderBy('date_paiement')->orderBy('id')->get();

        $paye = PaiementAffectation::query()->whereIn('frais_eleve_id', $frais->pluck('id'))
            ->whereIn('paiement_id', $paiements->pluck('id'))
            ->toBase()->selectRaw('frais_eleve_id, SUM(montant) as total')->groupBy('frais_eleve_id')->pluck('total', 'frais_eleve_id')
            ->map(fn ($t) => (int) $t)->all();

        foreach ($paiements as $paiement) {
            $disponible = $paiement->montant - (int) $paiement->affectations_sum_montant;

            foreach ($frais as $ligne) {
                if ($disponible <= 0) {
                    break;
                }

                $part = min($disponible, $ligne->montant_net - ($paye[$ligne->id] ?? 0));

                if ($part > 0) {
                    PaiementAffectation::create(['paiement_id' => $paiement->id, 'frais_eleve_id' => $ligne->id, 'montant' => $part]);
                    $paye[$ligne->id] = ($paye[$ligne->id] ?? 0) + $part;
                    $disponible -= $part;
                }
            }
        }

        foreach ($frais as $ligne) {
            $ligne->update(['montant_paye' => $paye[$ligne->id] ?? 0]);
        }
    }

    /**
     * @return array{du: int, reduction: int, paye: int, reste: int, retard: int, avance: int, lignes: Collection, paiements: Collection}
     */
    public function situation(int $eleveId, int $anneeId): array
    {
        $lignes = FraisEleve::query()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $anneeId)
            ->with('typeFrais')->orderBy('date_limite')->orderBy('id')->get();
        $paiements = Paiement::query()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $anneeId)
            ->orderByDesc('date_paiement')->orderByDesc('id')->get();
        $verse = $paiements->where('statut', 'valide')->sum('montant');

        return [
            'du' => $lignes->sum('montant_net'),
            'reduction' => $lignes->sum('reduction'),
            'paye' => $verse,
            'reste' => $lignes->sum('reste'),
            'retard' => $lignes->filter(fn (FraisEleve $f) => $f->jours_de_retard > 0)->sum('reste'),
            'avance' => $verse - $lignes->sum('montant_paye'),
            'lignes' => $lignes,
            'paiements' => $paiements,
        ];
    }
}
