<?php

namespace App\Http\Controllers\Api\Enseignant;

use App\Http\Resources\AbsenceResource;
use App\Models\Absence;
use App\Models\Inscription;
use App\Services\AppelService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AbsenceController extends EspaceEnseignantController
{
    /** Absences dans ses matières et dans ses classes, de l'année en cours. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return AbsenceResource::collection(Absence::query()->desAffectations($this->affectations())
            ->when($request->integer('matiere_id'), fn ($q, $id) => $q->where('matiere_id', $id))
            ->when($request->integer('classe_id'), fn ($q, $id) => $q->whereIn('eleve_id', Inscription::query()->actives()->where('classe_id', $id)->select('eleve_id')))
            ->when($request->date('date'), fn ($q, $date) => $q->whereDate('date_absence', $date))
            ->with(['eleve', 'matiere'])->orderByDesc('date_absence')->orderByDesc('heure_debut')->orderByDesc('id')->paginate(30));
    }

    public function store(Request $request, NotificationService $notifications): JsonResponse
    {
        $donnees = $request->validate($this->regles() + ['eleve_id' => ['required', 'integer', 'exists:eleves,id'], 'justifiee' => ['boolean'], 'motif' => ['nullable', 'string', 'max:255']], AppelService::messagesDate('date_absence'));

        return $this->enregistrer($donnees, [$donnees], $notifications);
    }

    /**
     * Appel d'une classe : seuls les absents sont envoyés. L'appel est gardé même si tout le monde est présent
     * (avec classe_id). Les anciennes versions de l'application, sans classe_id, restent acceptées.
     */
    public function bulkStore(Request $request, AppelService $appels): JsonResponse
    {
        $donnees = $request->validate($this->regles() + [
            'classe_id' => ['nullable', 'integer', 'exists:classes,id'],
            'absences' => ['required_without:classe_id', 'array', 'max:500'],
            'absences.*.eleve_id' => ['required', 'integer', 'distinct', 'exists:eleves,id'],
            'absences.*.justifiee' => ['boolean'],
            'absences.*.motif' => ['nullable', 'string', 'max:255'],
        ], AppelService::messagesDate('date_absence'));
        $lignes = $donnees['absences'] ?? [];
        $enseignant = $this->enseignant();
        $matiereId = (int) $donnees['matiere_id'];

        foreach ($lignes as $ligne) {
            if (!$enseignant->enseigneA((int) $ligne['eleve_id'], $matiereId)) {
                throw ValidationException::withMessages(['eleve_id' => 'Vous n\'enseignez pas cette matière à un des élèves choisis.']);
            }
        }

        $classes = $this->affectations()->where('matiere_id', $matiereId)->pluck('classe_id')->map(fn ($id) => (int) $id);
        $classeId = isset($donnees['classe_id']) ? (int) $donnees['classe_id']
            : (int) Inscription::query()->actives()->where('eleve_id', $lignes[0]['eleve_id'])->whereIn('classe_id', $classes)->value('classe_id');

        if (!$classes->contains($classeId)) {
            throw ValidationException::withMessages(['classe_id' => 'Vous n\'enseignez pas cette matière dans cette classe.']);
        }

        $resultat = $appels->faire($classeId, $matiereId, $enseignant, $request->user(), $donnees['date_absence'], $donnees['heure_debut'], $donnees['heure_fin'], $lignes, false, $this->annee());

        return response()->json([
            'message' => AppelService::message($resultat),
            'enregistrees' => $resultat['ajoutees'],
            'deja_signalees' => $resultat['deja'],
        ], 201);
    }

    /** Corriger une erreur d'appel. */
    public function destroy(int $id): JsonResponse
    {
        $absence = Absence::findOrFail($id);
        abort_unless($this->enseignant()->enseigneA($absence->eleve_id, $absence->matiere_id), 403, 'Vous n\'avez pas accès à cette absence.');
        $absence->delete();

        return response()->json(['message' => 'Absence supprimée.']);
    }

    private function enregistrer(array $seance, array $lignes, NotificationService $notifications): JsonResponse
    {
        $annee = $this->annee();
        $eleves = array_map('intval', array_column($lignes, 'eleve_id'));
        $enseignant = $this->enseignant();

        foreach ($eleves as $eleveId) {
            if (!$enseignant->enseigneA($eleveId, (int) $seance['matiere_id'])) {
                throw ValidationException::withMessages(['eleve_id' => 'Vous n\'enseignez pas cette matière à un des élèves choisis.']);
            }
        }

        $dejaSignales = Absence::query()->whereIn('eleve_id', $eleves)->whereDate('date_absence', $seance['date_absence'])->get()
            ->filter(fn ($a) => $a->heure_debut->format('H:i') < $seance['heure_fin'] && ($a->heure_fin?->format('H:i') ?? '24:00') > $seance['heure_debut'])
            ->pluck('eleve_id');

        $creees = DB::transaction(fn () => collect($lignes)->reject(fn ($l) => $dejaSignales->contains($l['eleve_id']))->map(fn ($l) => Absence::create([
            'eleve_id' => $l['eleve_id'], 'matiere_id' => $seance['matiere_id'], 'date_absence' => $seance['date_absence'],
            'heure_debut' => $seance['heure_debut'], 'heure_fin' => $seance['heure_fin'],
            'motif' => $l['motif'] ?? null, 'justifiee' => $l['justifiee'] ?? false, 'annee_scolaire_id' => $annee->id,
        ])));

        $creees->each(fn ($a) => $notifications->notifierParentsDeAbsence($a->load(['eleve', 'matiere'])));
        $deja = count($lignes) - $creees->count();

        return response()->json([
            'message' => match (true) {
                $creees->isEmpty() => 'Ces absences étaient déjà signalées.',
                default => ($creees->count() > 1 ? $creees->count() . ' absences enregistrées.' : '1 absence enregistrée.') . ' Les parents sont prévenus.' . ($deja ? " Déjà signalée(s) : $deja." : ''),
            },
            'enregistrees' => $creees->count(),
            'deja_signalees' => $deja,
        ], 201);
    }

    /** Mêmes règles que sur le site. */
    private function regles(): array
    {
        return [
            'matiere_id' => ['required', 'integer', 'exists:matieres,id'],
            'date_absence' => AppelService::regleDate(),
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
        ];
    }
}
