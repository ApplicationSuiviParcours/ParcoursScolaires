<?php

namespace App\Exports;

use App\Models\Evaluation;
use App\Models\Note;
use Illuminate\Support\Str;

/** Notes d'une seule évaluation, triées par nom d'élève. */
class NotesEvaluationExport extends TableauExport
{
    public function __construct(private Evaluation $evaluation)
    {
        $lignes = Note::query()->where('evaluation_id', $evaluation->id)
            ->with(['eleve', 'evaluation'])
            ->get()
            ->sortBy(fn (Note $note) => [$note->eleve?->nom, $note->eleve?->prenom])
            ->map(fn (Note $note) => [
                (string) $note->eleve?->matricule,
                $note->eleve?->nom,
                $note->eleve?->prenom,
                $note->note,
                (float) ($evaluation->bareme ?: 20),
                $note->note_sur_20,
                $note->observation,
            ])
            ->values()->all();

        parent::__construct(['Matricule', 'Nom', 'Prénom', 'Note', 'Barème', 'Note sur 20', 'Observation'], $lignes);
    }

    public function nomFichier(): string
    {
        return Str::slug("notes {$this->evaluation->nom}") . '.xlsx';
    }
}
