<?php

namespace App\Http\Controllers\Api\Enseignant;

use App\Http\Resources\EvaluationResource;
use App\Models\EnseignantMatiereClasse;
use App\Models\Etablissement;
use App\Models\Evaluation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EvaluationController extends EspaceEnseignantController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $evaluations = Evaluation::query()->where('enseignant_id', $this->enseignant()->id)->where('annee_scolaire_id', $this->annee()->id)
            ->when($request->integer('matiere_id'), fn ($q, $id) => $q->where('matiere_id', $id))
            ->when($request->integer('classe_id'), fn ($q, $id) => $q->where('classe_id', $id))
            ->with(['matiere', 'classe'])->withCount('notes')
            ->orderByDesc('date_evaluation')->orderByDesc('id')->paginate(20);

        return EvaluationResource::collection($evaluations);
    }

    public function store(Request $request): JsonResponse
    {
        $donnees = $request->validate(['matiere_classe_id' => ['required', 'integer', 'exists:enseignant_matiere_classe,id']] + $this->regles());
        $affectation = EnseignantMatiereClasse::findOrFail($donnees['matiere_classe_id']);
        abort_unless($affectation->enseignant_id === $this->enseignant()->id, 403, 'Cette classe ne vous est pas confiée.');
        unset($donnees['matiere_classe_id']);

        $evaluation = Evaluation::create($donnees + $affectation->only('enseignant_id', 'matiere_id', 'classe_id', 'annee_scolaire_id') + ['type' => 'devoir', 'bareme' => 20]);

        return response()->json(['message' => 'Évaluation créée.', 'evaluation' => new EvaluationResource($evaluation->load(['matiere', 'classe']))], 201);
    }

    /** L'évaluation et toute la classe, avec la note de chacun quand elle existe. */
    public function show(int $id): EvaluationResource
    {
        $evaluation = $this->mienne($id)->load(['matiere', 'classe', 'notes']);
        $notes = $evaluation->notes->keyBy('eleve_id');

        return (new EvaluationResource($evaluation))->additional([
            'eleves' => $this->inscrits($evaluation->classe_id)->map(fn ($e) => $this->fiche($e) + [
                'note' => $notes->has($e->id) ? (float) $notes[$e->id]->note : null,
                'observation' => $notes->get($e->id)?->observation,
            ]),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $evaluation = $this->mienne($id);
        $donnees = $request->validate($this->regles(true));
        $plusHaute = (float) $evaluation->notes()->max('note');

        if (isset($donnees['bareme']) && $plusHaute > $donnees['bareme']) {
            throw ValidationException::withMessages(['bareme' => "Une note de $plusHaute est déjà saisie : le barème ne peut pas être plus bas."]);
        }

        $evaluation->update($donnees);

        return response()->json(['message' => 'Évaluation modifiée.', 'evaluation' => new EvaluationResource($evaluation->load(['matiere', 'classe'])->loadCount('notes'))]);
    }

    public function destroy(int $id): JsonResponse
    {
        $evaluation = $this->mienne($id);
        abort_if($evaluation->hasNotes(), 409, 'Des notes sont déjà saisies : cette évaluation ne peut plus être supprimée.');
        $evaluation->delete();

        return response()->json(['message' => 'Évaluation supprimée.']);
    }

    private function mienne(int $id): Evaluation
    {
        $evaluation = Evaluation::findOrFail($id);
        abort_unless($evaluation->enseignant_id === $this->enseignant()->id, 403, 'Cette évaluation ne vous appartient pas.');

        return $evaluation;
    }

    /** Mêmes règles que sur le site. */
    private function regles(bool $modification = false): array
    {
        $presence = $modification ? 'sometimes' : 'required';

        return [
            'nom' => [$presence, 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', Rule::in(array_keys(Evaluation::getTypesForEnseignant()))],
            'periode' => [$presence, 'required', 'string', Rule::in(Etablissement::courant()->periodes())],
            'date_evaluation' => [$presence, 'required', 'date'],
            'coefficient' => [$presence, 'required', 'numeric', 'min:0.5', 'max:10'],
            'bareme' => ['sometimes', 'required', 'numeric', 'min:1', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
