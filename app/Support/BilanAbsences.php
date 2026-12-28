<?php

namespace App\Support;

use App\Models\Absence;
use App\Models\AnneeScolaire;
use Illuminate\Support\Carbon;

/**
 * Heures d'absence d'un élève sur une période du bulletin, justifiées ou non.
 * Les périodes suivent le calendrier de l'école (comme Etablissement::periodeActuelle) :
 * trimestres de la rentrée à décembre, de janvier à mars, d'avril à la fin de l'année ;
 * semestres de la rentrée à janvier, puis de février à la fin de l'année.
 */
final class BilanAbsences
{
    /** @return array{0: Carbon, 1: Carbon}|null */
    public static function bornes(AnneeScolaire $annee, string $periode): ?array
    {
        $debut = Carbon::parse($annee->date_debut)->startOfDay();
        $fin = Carbon::parse($annee->date_fin)->endOfDay();
        $an = $debut->month >= 8 ? $debut->year + 1 : $debut->year; // année civile du second semestre

        $limites = match ($periode) {
            'Trimestre 1' => [$debut, Carbon::create($an - 1, 12, 31)->endOfDay()],
            'Trimestre 2' => [Carbon::create($an, 1, 1), Carbon::create($an, 3, 31)->endOfDay()],
            'Trimestre 3' => [Carbon::create($an, 4, 1), $fin],
            'Semestre 1' => [$debut, Carbon::create($an, 1, 31)->endOfDay()],
            'Semestre 2' => [Carbon::create($an, 2, 1), $fin],
            default => null,
        };

        return $limites ? [$limites[0]->max($debut), $limites[1]->min($fin)] : null;
    }

    /** @return array{heures: float, justifiees: float, non_justifiees: float, nombre: int}|null */
    public static function pour(int $eleveId, AnneeScolaire $annee, string $periode): ?array
    {
        $bornes = self::bornes($annee, $periode);
        if (!$bornes) {
            return null;
        }

        $absences = Absence::query()->where('eleve_id', $eleveId)->where('annee_scolaire_id', $annee->id)
            ->whereDate('date_absence', '>=', $bornes[0]->toDateString())->whereDate('date_absence', '<=', $bornes[1]->toDateString())->get();
        $duree = fn (Absence $a) => $a->heure_debut && $a->heure_fin && $a->heure_fin->format('H:i') > $a->heure_debut->format('H:i')
            ? round(($a->heure_debut->copy()->setDate(2000, 1, 1)->diffInMinutes($a->heure_fin->copy()->setDate(2000, 1, 1))) / 60, 1)
            : 1.0;

        $justifiees = $absences->where('justifiee', true)->sum($duree);
        $total = $absences->sum($duree);

        return ['heures' => (float) $total, 'justifiees' => (float) $justifiees, 'non_justifiees' => (float) ($total - $justifiees), 'nombre' => $absences->count()];
    }

    /** « 3 h », « 1,5 h ». */
    public static function heures(float $h): string
    {
        return rtrim(rtrim(number_format($h, 1, ',', ' '), '0'), ',') . ' h';
    }
}
