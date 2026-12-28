<?php

namespace App\Http\Controllers\Admin;

use App\Exports\NotesEvaluationExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\EnseignantMatiereClasse;
use App\Models\Evaluation;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\AnneeScolaire;
use Illuminate\Support\Facades\Auth;

class EvaluationAdminController extends Controller
{
    /**
     * Affiche la liste des évaluations
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $classe_id = $request->get('classe_id');
        $matiere_id = $request->get('matiere_id');
        $periode = $request->get('periode');
        $type = $request->get('type');
        $quand = $request->get('quand');

        $filtres = Evaluation::query()
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('nom', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->when($classe_id, fn ($q) => $q->where('classe_id', $classe_id))
            ->when($matiere_id, fn ($q) => $q->where('matiere_id', $matiere_id))
            ->when($periode, fn ($q) => $q->where('periode', $periode))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($request->get('annee_scolaire_id'), fn ($q, $annee) => $q->where('annee_scolaire_id', $annee));

        $evaluations = (clone $filtres)
            ->when($quand === 'a_venir', fn ($q) => $q->upcoming())
            ->when($quand === 'passees', fn ($q) => $q->past())
            ->with(['classe', 'matiere', 'anneeScolaire', 'enseignant'])
            ->withCount('notes')
            ->orderBy('date_evaluation', $quand === 'a_venir' ? 'asc' : 'desc')
            ->paginate(\App\Support\Pagination::parPage())
            ->withQueryString();

        $totalEvaluations = (clone $filtres)->count();
        $sansNote = (clone $filtres)->past()->doesntHave('notes')->count();
        $upcomingCount = (clone $filtres)->whereDate('date_evaluation', '>=', today())->count();
        $pastCount = (clone $filtres)->whereDate('date_evaluation', '<', today())->count();

        $classes = Classe::orderBy('nom')->get();
        $matieres = Matiere::orderBy('nom')->get();
        $anneeScolaires = AnneeScolaire::orderBy('date_debut', 'desc')->get();
        $types = Evaluation::getTypesForAdmin();
        $periodes = \App\Models\Etablissement::courant()->periodes();

        return view('admin.evaluations.index', compact(
            'evaluations', 'search', 'classe_id', 'matiere_id', 'periode', 'type', 'quand',
            'classes', 'matieres', 'anneeScolaires', 'types', 'periodes', 'totalEvaluations', 'upcomingCount', 'pastCount', 'sansNote'
        ));
    }

    /**
     * Affiche le formulaire de création
     */
    public function create()
    {
        $etablissement = \App\Models\Etablissement::courant();
        $evaluation = new Evaluation(request()->only(['classe_id', 'matiere_id']) + [
            'annee_scolaire_id' => AnneeScolaire::where('active', true)->value('id'),
            'type' => 'devoir',
            'bareme' => $etablissement->note_max ?: 20,
            'coefficient' => 1,
            'periode' => $etablissement->periodeActuelle(),
        ]);

        return view('admin.evaluations.formulaire', $this->donneesFormulaire($evaluation));
    }

    private function donneesFormulaire(Evaluation $evaluation): array
    {
        return [
            'evaluation' => $evaluation,
            'classes' => Classe::orderBy('nom')->get(),
            'matieres' => Matiere::orderBy('nom')->get(),
            'anneeScolaires' => AnneeScolaire::orderBy('date_debut', 'desc')->get(),
            'types' => Evaluation::getTypesForAdmin(),
            'periodes' => \App\Models\Etablissement::courant()->periodes(),
            // Qui enseigne quoi : l'évaluation sera visible par cet enseignant
            'affectations' => EnseignantMatiereClasse::with('enseignant')->get()
                ->mapWithKeys(fn ($a) => [$a->classe_id . '-' . $a->matiere_id => $a->enseignant ? $a->enseignant->prenom . ' ' . $a->enseignant->nom : null]),
        ];
    }

    /**
     * Enregistre une nouvelle évaluation
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
            'annee_scolaire_id' => 'required|exists:annee_scolaires,id',
            'type' => 'required|in:' . implode(',', array_keys(Evaluation::getTypesForAdmin())),
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'date_evaluation' => 'required|date',
            'coefficient' => 'required|numeric|min:1|max:10',
            'bareme' => 'required|numeric|min:1|max:100',
            'periode' => ['required', 'string', \Illuminate\Validation\Rule::in(\App\Models\Etablissement::courant()->periodes())],
        ]);

        // L'enseignant de cette matière dans cette classe, pour qu'il retrouve l'évaluation chez lui
        $validated['enseignant_id'] = EnseignantMatiereClasse::query()
            ->where('classe_id', $validated['classe_id'])
            ->where('matiere_id', $validated['matiere_id'])
            ->value('enseignant_id');

        $evaluation = Evaluation::create($validated);

        return redirect()->route('admin.evaluations.show', $evaluation)
            ->with('success', 'Évaluation créée avec succès.');
    }

    /**
     * Affiche une évaluation spécifique
     */
    public function show(Evaluation $evaluation)
    {
        $evaluation->load(['classe', 'matiere', 'anneeScolaire', 'enseignant', 'notes.eleve']);

        // Statistiques ramenées sur 20, quel que soit le barème
        $sur20 = $evaluation->notesSur20();
        $statistiques = [
            'moyenne' => $sur20->avg(),
            'taux_reussite' => $evaluation->tauxReussite(),
            'notes_count' => $sur20->count(),
            'notes_min' => $sur20->min(),
            'notes_max' => $sur20->max(),
            'attendues' => $evaluation->classe ? \App\Models\Inscription::query()->actives()->where('classe_id', $evaluation->classe_id)->count() : null,
        ];

        return view('admin.evaluations.show', compact('evaluation', 'statistiques'));
    }

    /**
     * Affiche le formulaire d'édition
     */
    public function edit(Evaluation $evaluation)
    {
        return view('admin.evaluations.formulaire', $this->donneesFormulaire($evaluation));
    }

    /**
     * Met à jour une évaluation
     */
    public function update(Request $request, Evaluation $evaluation)
    {
        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
            'annee_scolaire_id' => 'required|exists:annee_scolaires,id',
            'type' => 'required|in:' . implode(',', array_keys(Evaluation::getTypesForAdmin())),
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'date_evaluation' => 'required|date',
            'coefficient' => 'required|numeric|min:1|max:10',
            'bareme' => 'required|numeric|min:1|max:100',
            'periode' => ['required', 'string', \Illuminate\Validation\Rule::in(\App\Models\Etablissement::courant()->periodes())],
        ]);

        // Si la classe ou la matière change, l'évaluation suit leur enseignant
        if ($evaluation->classe_id != $validated['classe_id'] || $evaluation->matiere_id != $validated['matiere_id']) {
            $validated['enseignant_id'] = EnseignantMatiereClasse::query()
                ->where('classe_id', $validated['classe_id'])
                ->where('matiere_id', $validated['matiere_id'])
                ->value('enseignant_id');
        }

        $evaluation->update($validated);

        return redirect()->route('admin.evaluations.show', $evaluation)
            ->with('success', 'Évaluation mise à jour avec succès.');
    }

    /**
     * Supprime une évaluation
     */
    public function destroy(Evaluation $evaluation)
    {
        // Vérification si l'évaluation a des notes avant suppression
        if ($evaluation->hasNotes()) {
            return redirect()->route('admin.evaluations.show', $evaluation)
                ->with('error', 'Impossible de supprimer cette évaluation car elle a déjà des notes saisies.');
        }

        $evaluation->delete();

        return redirect()->route('admin.evaluations.index')
            ->with('success', 'Évaluation supprimée avec succès.');
    }

    /**
     * Affiche les évaluations à venir
     */
    public function upcoming()
    {
        return redirect()->route('admin.evaluations.index', ['quand' => 'a_venir']);
    }

    /**
     * Affiche les évaluations passées
     */
    public function past()
    {
        return redirect()->route('admin.evaluations.index', ['quand' => 'passees']);
    }

    /**
     * Duplique une évaluation
     */
    public function duplicate(Evaluation $evaluation)
    {
        $newEvaluation = $evaluation->replicate();
        $newEvaluation->nom = $newEvaluation->nom . ' (copie)';
        $newEvaluation->date_evaluation = now()->addDays(7);
        $newEvaluation->save();

        return redirect()->route('admin.evaluations.show', $newEvaluation)
            ->with('success', 'Évaluation dupliquée avec succès.');
    }

    /**
     * Exporte les notes d'une évaluation
     */
    public function export(Evaluation $evaluation)
    {
        $export = new NotesEvaluationExport($evaluation);

        return Excel::download($export, $export->nomFichier());
    }
}