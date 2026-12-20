<?php

namespace App\Http\Controllers\Api\Enseignant;

use App\Http\Resources\NoteResource;
use App\Models\Evaluation;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NoteController extends EspaceEnseignantController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return NoteResource::collection(Note::query()
            ->whereHas('evaluation', fn ($q) => $q->where('enseignant_id', $this->enseignant()->id))
            ->when($request->integer('evaluation_id'), fn ($q, $id) => $q->where('evaluation_id', $id))
            ->when($request->integer('eleve_id'), fn ($q, $id) => $q->where('eleve_id', $id))
            ->with(['evaluation.matiere', 'eleve'])->orderByDesc('created_at')->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $donnees = $request->validate(['evaluation_id' => ['required', 'integer', 'exists:evaluations,id'], 'eleve_id' => ['required', 'integer', 'exists:eleves,id']] + $this->regles($request));
        $evaluation = $this->evaluation($donnees['evaluation_id'], [$donnees['eleve_id']]);
        $note = Note::updateOrCreate(['evaluation_id' => $evaluation->id, 'eleve_id' => $donnees['eleve_id']], ['note' => $donnees['note'], 'observation' => $donnees['observation'] ?? null]);

        return response()->json(['message' => 'Note enregistrée.', 'note' => new NoteResource($note->load(['evaluation', 'eleve']))], 201);
    }

    /** Toute la classe d'un coup. Une note vide efface celle qui existait. */
    public function bulkStore(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'evaluation_id' => ['required', 'integer', 'exists:evaluations,id'],
            'notes' => ['required', 'array', 'max:500'],
            'notes.*.eleve_id' => ['required', 'integer', 'distinct', 'exists:eleves,id'],
        ] + $this->regles($request, 'notes.*.', 'present'));

        $evaluation = $this->evaluation($donnees['evaluation_id'], array_column($donnees['notes'], 'eleve_id'));

        DB::transaction(function () use ($donnees, $evaluation) {
            foreach ($donnees['notes'] as $ligne) {
                $cle = ['evaluation_id' => $evaluation->id, 'eleve_id' => $ligne['eleve_id']];

                if ($ligne['note'] === null) {
                    Note::query()->where($cle)->delete();
                } else {
                    Note::updateOrCreate($cle, ['note' => $ligne['note'], 'observation' => $ligne['observation'] ?? null]);
                }
            }
        });

        return response()->json(['message' => 'Notes enregistrées.', 'notes_count' => $evaluation->notes()->count()]);
    }

    private function regles(Request $request, string $prefixe = '', string $presence = 'required'): array
    {
        $bareme = Evaluation::baremePour($request->input('evaluation_id'));

        return [
            $prefixe . 'note' => [$presence, $presence === 'present' ? 'nullable' : 'required', 'numeric', 'min:0', "max:$bareme"],
            $prefixe . 'observation' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** L'évaluation est à lui, et tous ces élèves sont dans la classe évaluée. */
    private function evaluation(int $id, array $eleves): Evaluation
    {
        $evaluation = Evaluation::findOrFail($id);
        abort_unless($evaluation->enseignant_id === $this->enseignant()->id, 403, 'Cette évaluation ne vous appartient pas.');

        if (collect($eleves)->diff($this->inscrits($evaluation->classe_id)->pluck('id'))->isNotEmpty()) {
            throw ValidationException::withMessages(['notes' => 'Un des élèves n\'est pas inscrit dans la classe de cette évaluation.']);
        }

        return $evaluation;
    }
}
