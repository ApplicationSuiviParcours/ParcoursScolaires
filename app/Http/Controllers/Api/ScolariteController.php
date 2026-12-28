<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chapitre;
use App\Models\ClasseMatiere;
use App\Models\Eleve;
use App\Models\EnseignantMatiereClasse;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Matières, examens et programme de la classe d'un élève, pour l'application mobile.
 * L'élève lit les siens ; le parent ceux d'un de ses enfants (le middleware vérifie le lien).
 */
class ScolariteController extends Controller
{
    public function matieres(Request $request, ?int $eleve_id = null): JsonResponse
    {
        $inscription = $this->inscription($request, $eleve_id);
        if (! $inscription) {
            return response()->json(['classe' => null, 'matieres' => []]);
        }

        $enseignants = EnseignantMatiereClasse::query()->with('enseignant')
            ->where('classe_id', $inscription->classe_id)->where('annee_scolaire_id', $inscription->annee_scolaire_id)
            ->get()->groupBy('matiere_id');

        $matieres = ClasseMatiere::query()->with('matiere')->where('classe_id', $inscription->classe_id)->get()
            ->filter(fn (ClasseMatiere $cm) => $cm->matiere)
            ->map(fn (ClasseMatiere $cm) => [
                'id' => $cm->matiere->id,
                'nom' => $cm->matiere->nom,
                'code' => $cm->matiere->code,
                'coefficient' => (float) ($cm->coefficient ?: $cm->matiere->coefficient ?: 1),
                'enseignants' => ($enseignants[$cm->matiere_id] ?? collect())->pluck('enseignant')->filter()->unique('id')
                    ->map(fn ($e) => ['id' => $e->id, 'nom' => trim("{$e->prenom} {$e->nom}")])->values(),
            ])->sortBy('nom', SORT_NATURAL | SORT_FLAG_CASE)->values();

        return response()->json(['classe' => $inscription->classe?->nom, 'matieres' => $matieres]);
    }

    public function examens(Request $request, ?int $eleve_id = null): JsonResponse
    {
        $inscription = $this->inscription($request, $eleve_id);
        if (! $inscription) {
            return response()->json(['a_venir' => [], 'resultats' => []]);
        }

        $aVenir = Evaluation::query()->with('matiere')->where('type', 'examen')
            ->where('classe_id', $inscription->classe_id)->whereDate('date_evaluation', '>=', today())
            ->orderBy('date_evaluation')->orderBy('id')->get()
            ->map(fn (Evaluation $e) => [
                'id' => $e->id, 'nom' => $e->nom, 'matiere' => $e->matiere?->nom, 'date' => $e->date_evaluation?->format('Y-m-d'),
                'periode' => $e->periode, 'coefficient' => $e->coefficient, 'bareme' => (float) ($e->bareme ?: 20), 'description' => $e->description,
            ]);

        $resultats = Note::query()->with('evaluation.matiere')->where('eleve_id', $inscription->eleve_id)
            ->whereHas('evaluation', fn ($q) => $q->where('type', 'examen')->where('annee_scolaire_id', $inscription->annee_scolaire_id))
            ->get()->sortByDesc(fn (Note $n) => [$n->evaluation->date_evaluation?->format('Y-m-d'), $n->id])
            ->map(fn (Note $n) => [
                'id' => $n->id, 'nom' => $n->evaluation->nom, 'matiere' => $n->evaluation->matiere?->nom,
                'date' => $n->evaluation->date_evaluation?->format('Y-m-d'), 'periode' => $n->evaluation->periode,
                'note' => $n->note, 'bareme' => (float) ($n->evaluation->bareme ?: 20), 'note_sur_20' => $n->note_sur_20,
                'coefficient' => $n->evaluation->coefficient,
                'appreciation' => $n->observation ?: $n->appreciation_auto,
            ])->values();

        return response()->json(['annee' => $inscription->anneeScolaire?->nom, 'a_venir' => $aVenir, 'resultats' => $resultats]);
    }

    public function programme(Request $request, ?int $eleve_id = null): JsonResponse
    {
        $inscription = $this->inscription($request, $eleve_id);
        if (! $inscription) {
            return response()->json(['matieres' => []]);
        }

        $eleve = Eleve::query()->findOrFail($inscription->eleve_id);
        $affectations = EnseignantMatiereClasse::query()
            ->where('classe_id', $inscription->classe_id)->where('annee_scolaire_id', $inscription->annee_scolaire_id)->get();

        // Seuls les chapitres des enseignants de la classe, pour leur matière dans cette classe
        $chapitres = Chapitre::query()->with('matiere')->where('annee_scolaire_id', $inscription->annee_scolaire_id)
            ->where(function ($q) use ($affectations) {
                foreach ($affectations as $a) {
                    $q->orWhere(fn ($q) => $q->where('enseignant_id', $a->enseignant_id)->where('matiere_id', $a->matiere_id));
                }
            })
            ->when($affectations->isEmpty(), fn ($q) => $q->whereRaw('1 = 0'))
            ->withCount(['cours' => fn ($q) => $q->pourEleve($eleve)])
            ->orderBy('ordre')->orderBy('id')->get();

        $matieres = $chapitres->groupBy('matiere_id')->map(fn ($liste) => [
            'id' => $liste->first()->matiere?->id,
            'nom' => $liste->first()->matiere?->nom,
            'chapitres' => $liste->map(fn (Chapitre $c) => ['id' => $c->id, 'titre' => $c->titre, 'cours' => $c->cours_count])->values(),
        ])->sortBy('nom', SORT_NATURAL | SORT_FLAG_CASE)->values();

        return response()->json(['matieres' => $matieres]);
    }

    /** L'inscription en cours de l'élève connecté, ou de l'enfant demandé par le parent. */
    private function inscription(Request $request, ?int $eleveId): ?Inscription
    {
        $eleve = $eleveId === null ? ($request->user()->eleve ?? abort(404)) : Eleve::query()->findOrFail($eleveId);

        return $eleve->inscriptionActive;
    }
}
