<?php

namespace App\Support;

use App\Models\AnneeScolaire;
use App\Models\Etablissement;
use App\Models\Note;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Calculs partagés par les tableaux de bord (graphiques par mois, répartition des notes…).
 */
class Statistiques
{
    /** Tranches de notes sur 20 : [libellé, borne basse incluse, borne haute exclue] */
    public const TRANCHES = [['0-5', 0, 5], ['5-8', 5, 8], ['8-10', 8, 10], ['10-12', 10, 12], ['12-14', 12, 14], ['14-16', 14, 16], ['16-20', 16, 1000]];

    /**
     * Les mois de l'année scolaire (douze au plus), du premier au dernier.
     *
     * @return array<string, CarbonImmutable> clé « Y-m »
     */
    public static function mois(AnneeScolaire $annee): array
    {
        $debut = CarbonImmutable::parse($annee->date_debut ?? today()->subMonths(11))->startOfMonth();
        $fin = CarbonImmutable::parse($annee->date_fin ?? today())->startOfMonth();
        $mois = [];
        for ($m = $debut; $m <= $fin && count($mois) < 12; $m = $m->addMonth()) {
            $mois[$m->format('Y-m')] = $m;
        }

        return $mois;
    }

    /** Les douze derniers mois, jusqu'au mois en cours. */
    public static function douzeDerniersMois(): array
    {
        $mois = [];
        for ($m = CarbonImmutable::today()->startOfMonth()->subMonths(11); count($mois) < 12; $m = $m->addMonth()) {
            $mois[$m->format('Y-m')] = $m;
        }

        return $mois;
    }

    /**
     * Range des valeurs datées dans les mois : somme par mois, null pour un mois à venir.
     *
     * @param  iterable<array{0: mixed, 1: int|float}>  $lignes  [date, valeur]
     * @return array<string, int|float|null> libellé court du mois => total
     */
    public static function parMois(iterable $lignes, array $mois): array
    {
        $totaux = [];
        foreach ($lignes as [$date, $valeur]) {
            if ($date) {
                $cle = CarbonImmutable::parse($date)->format('Y-m');
                $totaux[$cle] = ($totaux[$cle] ?? 0) + $valeur;
            }
        }

        $resultat = [];
        foreach ($mois as $cle => $debut) {
            $libelle = rtrim(ucfirst($debut->translatedFormat('M')), '.');
            $resultat[$libelle] = $debut->isAfter(today()) ? null : ($totaux[$cle] ?? 0);
        }

        return $resultat;
    }

    /**
     * Nombre de notes dans chaque tranche, et la couleur de chaque barre selon le seuil de réussite.
     *
     * @return array{donnees: array<string, int>, couleurs: array<int, string>, total: int}
     */
    public static function repartitionNotes($requeteNotes): array
    {
        $sql = Note::SQL_SUR_20;
        $colonnes = collect(self::TRANCHES)->map(fn ($t, $i) => "SUM(CASE WHEN $sql >= {$t[1]} AND $sql < {$t[2]} THEN 1 ELSE 0 END) as t$i")->implode(', ');
        $ligne = (clone $requeteNotes)->reorder()->toBase()->selectRaw($colonnes)->first();
        $seuil = Etablissement::courant()->seuil_sur20;

        $donnees = [];
        $couleurs = [];
        foreach (self::TRANCHES as $i => [$libelle, $bas, $haut]) {
            $donnees[$libelle] = (int) ($ligne->{"t$i"} ?? 0);
            $couleurs[$i] = match (true) {
                $bas >= $seuil => 'bg-primary-500/80 dark:bg-primary-500/70',
                $haut <= $seuil => 'bg-red-400 dark:bg-red-500/80',
                default => 'bg-amber-400',
            };
        }

        return ['donnees' => $donnees, 'couleurs' => $couleurs, 'total' => array_sum($donnees)];
    }

    /**
     * Somme et nombre des notes sur 20 de chaque évaluation.
     *
     * @return Collection<int, object{evaluation_id: int, somme: float, nombre: int}>
     */
    public static function notesParEvaluation(iterable $evaluationIds): Collection
    {
        $sql = Note::SQL_SUR_20;

        return Note::query()->whereIn('evaluation_id', collect($evaluationIds)->all())->whereNotNull('note')
            ->reorder()->toBase()->selectRaw("evaluation_id, SUM($sql) as somme, COUNT(*) as nombre")
            ->groupBy('evaluation_id')->get()->keyBy('evaluation_id');
    }

    /**
     * Moyenne sur 20 de chaque classe, d'après les évaluations données (id => classe).
     *
     * @param  Collection  $evaluations  modèles Evaluation avec classe chargée
     * @return array<string, float> nom de la classe => moyenne, de la meilleure à la plus faible
     */
    public static function moyennesParClasse(Collection $evaluations, int $limite = 8): array
    {
        $notes = self::notesParEvaluation($evaluations->pluck('id'));

        return $evaluations->groupBy('classe_id')
            ->map(function ($liste) use ($notes) {
                $somme = $liste->sum(fn ($e) => (float) ($notes[$e->id]->somme ?? 0));
                $nombre = $liste->sum(fn ($e) => (int) ($notes[$e->id]->nombre ?? 0));

                return ['nom' => $liste->first()->classe?->nom ?? 'Classe', 'moyenne' => $nombre ? round($somme / $nombre, 2) : null];
            })
            ->filter(fn ($c) => $c['moyenne'] !== null)
            ->sortByDesc('moyenne')->take($limite)
            ->mapWithKeys(fn ($c) => [$c['nom'] => $c['moyenne']])->all();
    }

    /** 12,5 / 20 */
    public static function note(float $valeur): string
    {
        return rtrim(rtrim(number_format($valeur, 2, ',', ''), '0'), ',') . ' / 20';
    }

    /** 1 250 000 → « 1,3 M » ; pour les axes des graphiques */
    public static function court(float $valeur): string
    {
        return match (true) {
            $valeur >= 1_000_000 => rtrim(rtrim(number_format($valeur / 1_000_000, 1, ',', ''), '0'), ',') . ' M',
            $valeur >= 1_000 => rtrim(rtrim(number_format($valeur / 1_000, 1, ',', ''), '0'), ',') . ' k',
            default => (string) round($valeur, 1),
        };
    }
}
