<?php

namespace App\Http\Controllers\Enseignant;

use Maatwebsite\Excel\Facades\Excel;
use App\Exports\NotesEvaluationExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Enseignant;
use App\Models\Note;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\Inscription;
use App\Models\EnseignantMatiereClasse;
use Carbon\Carbon;

class NoteController extends Controller
{
    protected $enseignant;

    /**
     * Constructor avec middleware pour vérifier l'enseignant
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->enseignant = Enseignant::query()->where('user_id', Auth::id())->first();
            
            if (!$this->enseignant) {
                return redirect()->route('dashboard')
                    ->with('error', 'Aucun enseignant associé à ce compte.');
            }
            
            return $next($request);
        });
    }

    /**
     * « Saisir les notes » : les évaluations qui attendent des notes, puis toutes les notes (filtres et pages).
     * Route: GET /enseignant/notes -> name: enseignant.notes.index
     */
    public function index(Request $request)
    {
        $mesEvaluations = Evaluation::query()->where('enseignant_id', $this->enseignant->id);
        $filtres = $request->only(['classe', 'matiere', 'evaluation', 'eleve']);

        $query = Note::query()->with(['eleve', 'evaluation.matiere', 'evaluation.classe'])
            ->whereIn('evaluation_id', (clone $mesEvaluations)->select('id'))
            ->when($filtres['classe'] ?? null, fn ($q, $id) => $q->whereHas('evaluation', fn ($e) => $e->where('classe_id', $id)))
            ->when($filtres['matiere'] ?? null, fn ($q, $id) => $q->whereHas('evaluation', fn ($e) => $e->where('matiere_id', $id)))
            ->when($filtres['evaluation'] ?? null, fn ($q, $id) => $q->where('evaluation_id', $id))
            ->when($filtres['eleve'] ?? null, fn ($q, $texte) => $q->whereHas('eleve', fn ($e) => $e->where(fn ($e) => $e
                ->where('nom', 'like', "%$texte%")->orWhere('prenom', 'like', "%$texte%")->orWhere('matricule', 'like', "%$texte%"))));

        $statistiques = Note::statistiquesSur20(clone $query);
        $notes = $query->latest('updated_at')->paginate(\App\Support\Pagination::parPage())->withQueryString();

        // Évaluations déjà passées (ou du jour) dont des élèves n'ont pas encore de note
        $inscrits = Inscription::query()->actives()->whereIn('classe_id', (clone $mesEvaluations)->select('classe_id'))
            ->toBase()->selectRaw('classe_id, COUNT(*) as n')->groupBy('classe_id')->pluck('n', 'classe_id');
        $aNoter = (clone $mesEvaluations)->whereDate('date_evaluation', '<=', today())
            ->with(['classe:id,nom', 'matiere:id,nom'])->withCount('notes')
            ->orderByDesc('date_evaluation')->get()
            ->filter(fn ($e) => $e->notes_count < ($inscrits[$e->classe_id] ?? 0))
            ->each(fn ($e) => $e->setAttribute('inscrits', (int) ($inscrits[$e->classe_id] ?? 0)))
            ->values();

        return view('enseignant.notes', [
            'notes' => $notes,
            'aNoter' => $aNoter,
            'filtres' => $filtres,
            'statistiques' => $statistiques,
            'classes' => Classe::query()->whereIn('id', EnseignantMatiereClasse::query()->where('enseignant_id', $this->enseignant->id)->select('classe_id'))->orderBy('nom')->get(),
            'matieres' => Matiere::query()->whereIn('id', EnseignantMatiereClasse::query()->where('enseignant_id', $this->enseignant->id)->select('matiere_id'))->orderBy('nom')->get(),
            'evaluations' => (clone $mesEvaluations)->orderByDesc('date_evaluation')->get(['id', 'nom', 'date_evaluation']),
        ]);
    }

    /**
     * Ancien formulaire « une note » : la saisie se fait pour toute la classe sur la page de saisie.
     * Route: GET /enseignant/notes/create -> name: enseignant.notes.create
     */
    public function create(Request $request)
    {
        if ($request->filled('evaluation')) {
            $evaluation = Evaluation::query()->where('enseignant_id', $this->enseignant->id)->findOrFail($request->integer('evaluation'));

            return redirect()->route('enseignant.notes.quick', $evaluation);
        }

        return redirect()->route('enseignant.notes.index', array_filter([
            'classe' => $request->query('classe_id'),
            'matiere' => $request->query('matiere_id'),
        ]));
    }

    /**
     * Enregistre une nouvelle note
     * Route: POST /enseignant/notes -> name: enseignant.notes.store
     */
    public function store(Request $request)
    {
        $request->validate([
            'evaluation_id' => 'required|exists:evaluations,id',
            'eleve_id' => 'required|exists:eleves,id',
            'note' => 'required|numeric|min:0|max:' . Evaluation::baremePour($request->evaluation_id),
            'observation' => 'nullable|string|max:255'
        ]);

        // Vérifier que l'évaluation appartient à l'enseignant
        $evaluation = Evaluation::query()->where('id', $request->evaluation_id)
            ->where('enseignant_id', $this->enseignant->id)
            ->first();

        if (!$evaluation) {
            return back()->withErrors(['evaluation_id' => 'Cette évaluation ne vous appartient pas.'])->withInput();
        }

        // Vérifier que l'élève est dans la classe de l'évaluation
        $eleveDansClasse = Inscription::query()->where('eleve_id', $request->eleve_id)
            ->where('classe_id', $evaluation->classe_id)
            ->whereIn('statut', ['inscrit', 'active', '1'])
            ->exists();

        if (!$eleveDansClasse) {
            return back()->withErrors(['eleve_id' => "Cet élève n'est pas dans la classe de cette évaluation."])->withInput();
        }

        // Vérifier si une note existe déjà pour cet élève et cette évaluation
        $existe = Note::query()->where('eleve_id', $request->eleve_id)
            ->where('evaluation_id', $request->evaluation_id)
            ->exists();

        if ($existe) {
            return back()->withErrors(['error' => 'Une note existe déjà pour cet élève et cette évaluation.'])->withInput();
        }

        try {
            Note::create([
                'eleve_id' => $request->eleve_id,
                'evaluation_id' => $request->evaluation_id,
                'note' => $request->note,
                'observation' => $request->observation
            ]);

            return redirect()->route('enseignant.notes.index')
                ->with('success', 'Note enregistrée avec succès.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Une erreur est survenue lors de l\'enregistrement.'])->withInput();
        }
    }

    /**
     * Affiche les détails d'une note
     * Route: GET /enseignant/notes/{id} -> name: enseignant.notes.show
     */
    public function show($id)
    {
        return redirect()->route('enseignant.notes.edit', $id);
    }

    /**
     * Affiche le formulaire d'édition
     * Route: GET /enseignant/notes/{id}/edit -> name: enseignant.notes.edit
     */
    public function edit($id)
    {
        $note = Note::query()->with(['eleve', 'evaluation'])->findOrFail($id);

        // Vérifier que l'évaluation appartient à l'enseignant
        if ($note->evaluation->enseignant_id != $this->enseignant->id) {
            return redirect()->route('enseignant.notes.index')
                ->with('error', 'Vous n\'avez pas accès à cette note.');
        }

        $note->load(['evaluation.classe', 'evaluation.matiere']);

        return view('enseignant.notes-edit', compact('note'));
    }

    /**
     * Met à jour une note
     * Route: PUT /enseignant/notes/{id} -> name: enseignant.notes.update
     */
    public function update(Request $request, $id)
    {
        $note = Note::findOrFail($id);

        // Vérifier que l'évaluation appartient à l'enseignant
        if ($note->evaluation->enseignant_id != $this->enseignant->id) {
            return redirect()->route('enseignant.notes.index')
                ->with('error', 'Vous n\'avez pas accès à cette note.');
        }

        $request->validate([
            'note' => 'required|numeric|min:0|max:' . Evaluation::baremePour($note->evaluation_id),
            'observation' => 'nullable|string|max:255'
        ]);

        try {
            $note->update([
                'note' => $request->note,
                'observation' => $request->observation
            ]);

            return redirect()->route('enseignant.evaluations.show', $note->evaluation_id)
                ->with('success', 'Note de ' . trim($note->eleve?->prenom . ' ' . $note->eleve?->nom) . ' mise à jour.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Une erreur est survenue lors de la mise à jour.'])->withInput();
        }
    }

    /**
     * Supprime une note
     * Route: DELETE /enseignant/notes/{id} -> name: enseignant.notes.destroy
     */
    public function destroy($id)
    {
        try {
            $note = Note::findOrFail($id);

            // Vérifier que l'évaluation appartient à l'enseignant
            if ($note->evaluation->enseignant_id != $this->enseignant->id) {
                if (request()->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Vous n\'avez pas accès à cette note.'
                    ], 403);
                }
                return redirect()->route('enseignant.notes.index')
                    ->with('error', 'Vous n\'avez pas accès à cette note.');
            }

            $note->delete();

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Note supprimée avec succès.'
                ]);
            }

            return redirect()->route('enseignant.notes.index')
                ->with('success', 'Note supprimée avec succès.');
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la suppression.'
                ], 500);
            }

            return back()->with('error', 'Erreur lors de la suppression.');
        }
    }

    /**
     * Récupère les élèves d'une évaluation pour le formulaire
     * Route: GET /enseignant/notes/eleves/{evaluationId}
     */
    public function getElevesByEvaluation($evaluationId)
    {
        try {
            $evaluation = Evaluation::query()->where('id', $evaluationId)
                ->where('enseignant_id', $this->enseignant->id)
                ->firstOrFail();

            $eleves = Eleve::query()->whereHas('inscriptions', function($q) use ($evaluation) {
                $q->where('classe_id', $evaluation->classe_id)
                  ->whereIn('statut', ['inscrit', 'active', '1']);
            })->select('id', 'nom', 'prenom', 'matricule')->get();

            // Exclure les élèves qui ont déjà une note pour cette évaluation
            $elevesAvecNotes = Note::query()->where('evaluation_id', $evaluationId)
                ->pluck('eleve_id')
                ->toArray();

            $eleves = $eleves->filter(function($eleve) use ($elevesAvecNotes) {
                return !in_array($eleve->id, $elevesAvecNotes);
            })->values();

            return response()->json([
                'success' => true,
                'data' => $eleves,
                'bareme' => $evaluation->bareme ?? 20
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des élèves.'
            ], 500);
        }
    }

    /**
     * Saisie rapide des notes pour une évaluation
     * Route: GET /enseignant/notes/quick/{evaluation}
     */
    public function quick($evaluationId)
    {
        $evaluation = Evaluation::query()->where('id', $evaluationId)
            ->where('enseignant_id', $this->enseignant->id)
            ->with(['classe', 'matiere'])
            ->firstOrFail();

        // Récupérer les élèves de la classe
        $eleves = Eleve::query()->whereHas('inscriptions', fn ($q) => $q->actives()->where('classe_id', $evaluation->classe_id))
            ->orderBy('nom')->orderBy('prenom')->get();

        // Récupérer les notes existantes
        $notesExistantes = Note::query()->where('evaluation_id', $evaluationId)
            ->get()
            ->keyBy('eleve_id');

        return view('enseignant.notes-quick', compact('evaluation', 'eleves', 'notesExistantes'));
    }

    /**
     * Enregistrement rapide des notes pour une évaluation
     * Route: POST /enseignant/notes/quick/{evaluation}
     */
    public function quickStore(Request $request, $evaluationId)
    {
        $evaluation = Evaluation::query()->where('id', $evaluationId)
            ->where('enseignant_id', $this->enseignant->id)
            ->firstOrFail();

        $request->validate([
            'notes' => 'required|array',
            'notes.*' => 'nullable|numeric|min:0|max:' . ($evaluation->bareme ?? 20),
            'observations' => 'nullable|array'
        ]);

        $inscrits = Inscription::query()->actives()->where('classe_id', $evaluation->classe_id)->pluck('eleve_id')->all();

        if (array_diff(array_keys(array_filter($request->notes, fn ($n) => $n !== null && $n !== '')), $inscrits)) {
            return back()->with('error', "Un des élèves n'est pas inscrit dans la classe de cette évaluation.");
        }

        DB::beginTransaction();

        try {
            foreach ($request->notes as $eleveId => $noteValue) {
                if ($noteValue !== null && $noteValue !== '') {
                    Note::updateOrCreate(
                        [
                            'eleve_id' => $eleveId,
                            'evaluation_id' => $evaluationId
                        ],
                        [
                            'note' => $noteValue,
                            'observation' => $request->observations[$eleveId] ?? null
                        ]
                    );
                }
            }

            DB::commit();

            $saisies = count(array_filter($request->notes, fn ($n) => $n !== null && $n !== ''));

            return redirect()->route('enseignant.evaluations.show', $evaluation)
                ->with('success', $saisies . ' note' . ($saisies > 1 ? 's' : '') . ' enregistrée' . ($saisies > 1 ? 's' : '') . '.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de l\'enregistrement des notes.');
        }
    }

    /**
     * Exporte en Excel les notes d'une évaluation
     */
    public function export($evaluationId)
    {
        $evaluation = Evaluation::query()->where('id', $evaluationId)
            ->where('enseignant_id', $this->enseignant->id)
            ->firstOrFail();

        $export = new NotesEvaluationExport($evaluation);

        return Excel::download($export, $export->nomFichier());
    }
}