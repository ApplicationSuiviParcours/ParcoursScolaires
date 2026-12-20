<?php

namespace App\Services;

use App\Models\Etablissement;
use App\Models\Inscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Chiffres de toutes les écoles, chacune sur sa propre année active.
 */
class TableauPlateforme
{
    /** @return array<int, array{annee: ?string, inscrits: int, evalues: int, admis: int, reussite: ?int}> */
    public function pour(Collection $etablissements): array
    {
        $ids = $etablissements->pluck('id');
        $annees = DB::table('annee_scolaires')->whereIn('etablissement_id', $ids)->where('active', true)->get(['id', 'nom', 'etablissement_id'])->keyBy('etablissement_id');

        $inscrits = Inscription::withoutGlobalScopes()->actives()
            ->whereIn('annee_scolaire_id', $annees->pluck('id'))
            ->toBase()->selectRaw('annee_scolaire_id, COUNT(DISTINCT eleve_id) as n')->groupBy('annee_scolaire_id')->pluck('n', 'annee_scolaire_id');

        $moyennes = DB::table('bulletins')->whereIn('annee_scolaire_id', $annees->pluck('id'))->whereNotNull('moyenne_generale')
            ->selectRaw('annee_scolaire_id, eleve_id, AVG(moyenne_generale) as moyenne')->groupBy('annee_scolaire_id', 'eleve_id')
            ->get()->groupBy('annee_scolaire_id');

        return $etablissements->mapWithKeys(function (Etablissement $etablissement) use ($annees, $inscrits, $moyennes) {
            $annee = $annees->get($etablissement->id);
            $eleves = $moyennes->get($annee?->id, collect());
            $admis = $eleves->filter(fn ($e) => round((float) $e->moyenne, 2) >= $etablissement->seuil_sur20)->count();

            return [$etablissement->id => [
                'annee' => $annee?->nom,
                'inscrits' => (int) ($inscrits[$annee?->id] ?? 0),
                'evalues' => $eleves->count(),
                'admis' => $admis,
                'reussite' => $eleves->isEmpty() ? null : (int) round($admis * 100 / $eleves->count()),
            ]];
        })->all();
    }

    public function totaux(): array
    {
        $bilan = collect($this->pour(Etablissement::query()->where('actif', true)->get()));
        $evalues = $bilan->sum('evalues');
        $actifs = DB::table('etablissements')->where('actif', true)->select('id');

        return [
            'inscrits' => $bilan->sum('inscrits'),
            'enseignants' => DB::table('enseignants')->whereIn('etablissement_id', $actifs)->count(),
            'classes' => DB::table('classes')->whereIn('etablissement_id', $actifs)->count(),
            'reussite' => $evalues ? (int) round($bilan->sum('admis') * 100 / $evalues) : null,
        ];
    }
}
