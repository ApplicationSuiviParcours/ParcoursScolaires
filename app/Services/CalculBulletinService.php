<?php

namespace App\Services;

use App\Models\AnneeScolaire;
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

    /** @var array<int, float|null> */
    private array $moyennesDeClasse = [];

    private ?int $anneeActiveId = null;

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

    /**
     * Moyenne générale d'un élève : moyenne de ses trimestres, chacun calculé comme son bulletin.
     */
    public function moyenneGenerale(Collection $notes): ?float
    {
        $moyennes = $notes
            ->filter(fn (Note $note) => $note->evaluation !== null)
            ->groupBy(fn (Note $note) => "{$note->evaluation->classe_id}|{$note->evaluation->annee_scolaire_id}|{$note->evaluation->periode}")
            ->map(fn (Collection $groupe) => $this->calculer($groupe, (int) $groupe->first()->evaluation->classe_id)['moyenne'])
            ->filter(fn ($moyenne) => $moyenne !== null);

        return $moyennes->isEmpty() ? null : round($moyennes->avg(), 2);
    }

    /** Notes de l'année scolaire active (toutes les notes si aucune année n'est active). */
    public function anneeActive(Collection $notes): Collection
    {
        $anneeId = $this->anneeActiveId();

        return $anneeId
            ? $notes->filter(fn (Note $note) => (int) $note->evaluation?->annee_scolaire_id === $anneeId)->values()
            : $notes;
    }

    /** Moyenne générale de l'élève pour l'année active. */
    public function moyenneActuelle(int $eleveId): ?float
    {
        return $this->moyenneGenerale($this->anneeActive(
            Note::query()->where('eleve_id', $eleveId)->with('evaluation.matiere')->get()
        ));
    }

    /** Moyenne des moyennes générales des élèves de la classe, pour l'année active. */
    public function moyenneClasse(int $classeId): ?float
    {
        return $this->moyennesDeClasse[$classeId] ??= $this->calculerMoyenneClasse($classeId);
    }

    private function calculerMoyenneClasse(int $classeId): ?float
    {
        $anneeId = $this->anneeActiveId();
        $moyennes = Note::query()
            ->whereHas('evaluation', fn ($q) => $q->where('classe_id', $classeId)
                ->when($anneeId, fn ($q) => $q->where('annee_scolaire_id', $anneeId)))
            ->with('evaluation.matiere')
            ->get()
            ->groupBy('eleve_id')
            ->map(fn (Collection $notes) => $this->moyenneGenerale($notes))
            ->filter(fn ($moyenne) => $moyenne !== null);

        return $moyennes->isEmpty() ? null : round($moyennes->avg(), 2);
    }

    /**
     * @return Collection<int, array{id: int, nom: string, coefficient: float, moyenne: float, nb_notes: int}>
     */
    public function moyennesParMatiere(Collection $notes): Collection
    {
        return $notes
            ->filter(fn (Note $note) => $note->evaluation?->matiere)
            ->groupBy(fn (Note $note) => $note->evaluation->matiere_id)
            ->map(function (Collection $groupe) {
                $evaluation = $groupe->first()->evaluation;

                return [
                    'id' => $evaluation->matiere->id,
                    'nom' => $evaluation->matiere->nom,
                    'coefficient' => (float) ($this->coefficientsDeClasse((int) $evaluation->classe_id)[$evaluation->matiere_id]
                        ?? $evaluation->matiere->coefficient ?? 1),
                    'moyenne' => round($this->moyenneMatiere($groupe), 2),
                    'nb_notes' => $groupe->count(),
                ];
            });
    }

    private function anneeActiveId(): ?int
    {
        return $this->anneeActiveId ??= AnneeScolaire::query()->where('active', true)->value('id');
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

    /**
     * Calcule les rangs pour tous les bulletins d'une classe/période
     */
    public function calculerRangs(int $classeId, int $anneeScolaireId, string $periode): void
    {
        $bulletins = Bulletin::where('classe_id', $classeId)
            ->where('annee_scolaire_id', $anneeScolaireId)
            ->where('periode', $periode)
            ->orderBy('moyenne_generale', 'desc')
            ->get();

        if ($bulletins->isEmpty()) return;

        // Calcul de la moyenne globale de la classe
        $moyenneClasse = round($bulletins->avg('moyenne_generale'), 2);

        $rang = 1;
        $moyennePrecedente = null;
        $rangPrecedent = 1;

        foreach ($bulletins as $index => $bulletin) {
            if ($moyennePrecedente !== null && $bulletin->moyenne_generale == $moyennePrecedente) {
                // Ex aequo - même rang
                $bulletin->rang = $rangPrecedent;
            } else {
                // Nouveau rang
                $bulletin->rang = $index + 1;
                $rangPrecedent = $index + 1;
            }
            
            // On sauvegarde la moyenne de classe pour chaque bulletin
            $bulletin->moyenne_classe = $moyenneClasse;
            
            $bulletin->save();
            $moyennePrecedente = $bulletin->moyenne_generale;
        }
    }
}
