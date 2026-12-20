<?php

namespace App\Services;

use App\Models\Bulletin;
use App\Models\ClasseMatiere;
use App\Models\Note;
use Illuminate\Support\Collection;

/**
 * Source unique du calcul des moyennes de bulletin.
 *
 * 1. Chaque note est ramenée sur 20 selon le barème de son évaluation.
 * 2. Moyenne d'une matière = notes pondérées par le coefficient de l'évaluation.
 * 3. Moyenne générale = moyennes des matières pondérées par le coefficient de la
 *    matière dans la classe (à défaut, le coefficient général de la matière).
 */
class CalculBulletinService
{
    /** @var array<int, Collection> */
    private array $coefficients = [];

    public function pourBulletin(Bulletin $bulletin): array
    {
        return $this->pourEleve(
            $bulletin->eleve_id,
            $bulletin->classe_id,
            $bulletin->annee_scolaire_id,
            $bulletin->periode
        );
    }

    public function pourEleve(int $eleveId, int $classeId, int $anneeScolaireId, string $periode): array
    {
        $notes = Note::query()
            ->where('eleve_id', $eleveId)
            ->whereHas('evaluation', fn ($q) => $q
                ->where('classe_id', $classeId)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->where('periode', $periode))
            ->with('evaluation.matiere')
            ->get();

        return $this->calculer($notes, $classeId);
    }

    /**
     * @return array{matieres: array<int, array>, total_points: float, total_coefficients: float, moyenne: ?float, nombre_notes: int}
     */
    public function calculer(Collection $notes, int $classeId): array
    {
        $matieres = [];
        $totalPoints = 0;
        $totalCoefficients = 0;

        $parMatiere = $notes
            ->filter(fn (Note $note) => $note->evaluation?->matiere)
            ->groupBy(fn (Note $note) => $note->evaluation->matiere_id);

        foreach ($parMatiere as $matiereId => $notesMatiere) {
            $matiere = $notesMatiere->first()->evaluation->matiere;
            $coefficient = (float) ($this->coefficientsDeClasse($classeId)[$matiereId] ?? $matiere->coefficient ?? 1);
            $moyenne = round($this->moyenneMatiere($notesMatiere), 2);

            $matieres[$matiereId] = [
                'matiere' => $matiere,
                'matiere_id' => $matiereId,
                'matiere_nom' => $matiere->nom,
                'matiere_code' => $matiere->code ?? '',
                'coefficient' => $coefficient,
                'coefficient_total' => $coefficient,
                'moyenne' => $moyenne,
                'total_points' => round($moyenne * $coefficient, 2),
                'notes' => $notesMatiere->map(fn (Note $note) => [
                    'id' => $note->id,
                    'note' => $note->note_sur_20,
                    'valeur' => $note->note_sur_20,
                    'type' => $note->evaluation->type ?? 'devoir',
                    'evaluation' => $note->evaluation->nom ?? 'Évaluation',
                    'date' => $note->evaluation->date_evaluation,
                    'coefficient' => $note->evaluation->coefficient ?? 1,
                    'appreciation' => $note->observation ?? '',
                ])->values()->all(),
            ];

            $totalPoints += $moyenne * $coefficient;
            $totalCoefficients += $coefficient;
        }

        uasort($matieres, fn ($a, $b) => strcmp($a['matiere_nom'], $b['matiere_nom']));

        return [
            'matieres' => $matieres,
            'total_points' => round($totalPoints, 2),
            'total_coefficients' => $totalCoefficients,
            'moyenne' => $totalCoefficients > 0 ? round($totalPoints / $totalCoefficients, 2) : null,
            'nombre_notes' => $notes->count(),
        ];
    }

    /** Moyenne sur 20 de notes d'une même matière, pondérée par le coefficient des évaluations. */
    public function moyenneMatiere(Collection $notes): float
    {
        $points = 0;
        $coefficients = 0;

        foreach ($notes as $note) {
            $coefficient = (float) ($note->evaluation->coefficient ?? 1);
            $points += $note->note_sur_20 * $coefficient;
            $coefficients += $coefficient;
        }

        return $coefficients > 0 ? $points / $coefficients : 0;
    }

    private function coefficientsDeClasse(int $classeId): Collection
    {
        return $this->coefficients[$classeId] ??= ClasseMatiere::query()
            ->where('classe_id', $classeId)
            ->pluck('coefficient', 'matiere_id');
    }
}
