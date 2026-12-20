<?php

namespace App\Services;

use App\Models\Eleve;
use App\Models\FraisEleve;
use App\Models\Inscription;
use App\Models\Paiement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Chiffres des pages financières. */
class BilanFinancier
{
    /** @return array{attendu: int, encaisse: int, reste: int, retard: int, taux: ?int} */
    public function annee(int $anneeId): array
    {
        $t = FraisEleve::query()->where('annee_scolaire_id', $anneeId)->toBase()
            ->selectRaw('COALESCE(SUM(montant_net),0) as attendu, COALESCE(SUM(montant_paye),0) as encaisse')->first();

        return [
            'attendu' => (int) $t->attendu,
            'encaisse' => (int) $t->encaisse,
            'reste' => (int) $t->attendu - (int) $t->encaisse,
            'retard' => (int) FraisEleve::query()->enRetard()->where('annee_scolaire_id', $anneeId)->sum(DB::raw('montant_net - montant_paye')),
            'taux' => $t->attendu > 0 ? (int) floor($t->encaisse * 100 / $t->attendu) : null,
        ];
    }

    /** @return Collection<int, array{classe: string, eleves: int, attendu: int, encaisse: int, reste: int, taux: ?int}> */
    public function parClasse(int $anneeId): Collection
    {
        $classes = Inscription::query()->actives()->where('annee_scolaire_id', $anneeId)->with('classe')->get()->keyBy('eleve_id');

        return FraisEleve::query()->where('annee_scolaire_id', $anneeId)->toBase()
            ->selectRaw('eleve_id, SUM(montant_net) as attendu, SUM(montant_paye) as encaisse')->groupBy('eleve_id')->get()
            ->groupBy(fn ($l) => $classes->get($l->eleve_id)?->classe?->nom ?? 'Élèves partis')
            ->map(fn (Collection $g, string $nom) => [
                'classe' => $nom,
                'eleves' => $g->count(),
                'attendu' => $a = (int) $g->sum('attendu'),
                'encaisse' => $e = (int) $g->sum('encaisse'),
                'reste' => $a - $e,
                'taux' => $a > 0 ? (int) floor($e * 100 / $a) : null,
            ])->sortBy('classe', SORT_NATURAL)->values();
    }

    /** Élèves de l'année avec leurs totaux ; ceux qui sont partis en devant de l'argent y restent. */
    public function eleves(int $anneeId): Builder
    {
        $somme = fn (string $expression) => FraisEleve::query()->withoutGlobalScopes()->selectRaw("COALESCE(SUM($expression),0)")
            ->whereColumn('frais_eleves.eleve_id', 'eleves.id')->where('annee_scolaire_id', $anneeId);

        return Eleve::query()->select('eleves.*')
            ->addSelect([
                'du' => $somme('montant_net'),
                'paye' => $somme('montant_paye'),
                'retard' => $somme('montant_net - montant_paye')->whereDate('date_limite', '<', today()),
                'retard_depuis' => FraisEleve::query()->withoutGlobalScopes()->selectRaw('MIN(date_limite)')
                    ->whereColumn('frais_eleves.eleve_id', 'eleves.id')->where('annee_scolaire_id', $anneeId)->enRetard(),
            ])
            ->where(fn ($q) => $q
                ->whereHas('inscriptions', fn ($q) => $q->where('annee_scolaire_id', $anneeId))
                ->orWhereIn('eleves.id', FraisEleve::query()->withoutGlobalScopes()->select('eleve_id')->where('annee_scolaire_id', $anneeId)))
            ->with(['inscriptions' => fn ($q) => $q->where('annee_scolaire_id', $anneeId)->with('classe')])
            ->orderBy('nom')->orderBy('prenom');
    }

    public function journal(array $filtres): Builder
    {
        return Paiement::query()->with(['eleve', 'anneeScolaire'])
            ->when($filtres['du'] ?? null, fn ($q, $d) => $q->whereDate('date_paiement', '>=', $d))
            ->when($filtres['au'] ?? null, fn ($q, $d) => $q->whereDate('date_paiement', '<=', $d))
            ->when($filtres['mode'] ?? null, fn ($q, $m) => $q->where('mode', $m))
            ->when($filtres['caissier'] ?? null, fn ($q, $c) => $q->where('caissier', $c))
            ->orderByDesc('date_paiement')->orderByDesc('id');
    }
}
