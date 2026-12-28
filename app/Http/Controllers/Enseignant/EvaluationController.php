<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Enseignant;
use App\Models\Evaluation;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\AnneeScolaire;
use App\Models\EnseignantMatiereClasse;
use App\Models\Note;

class EvaluationController extends Controller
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
     * Liste des évaluations : recherche, filtres et pages côté serveur.
     */
    public function index(Request $request)
    {
        $base = Evaluation::query()->where('enseignant_id', $this->enseignant->id);
        $filtres = $request->only(['q', 'classe_id', 'periode', 'quand']);

        $evaluations = (clone $base)->with(['classe', 'matiere'])->withCount('notes')
            ->when($filtres['q'] ?? null, fn ($q, $texte) => $q->where(fn ($q) => $q->where('nom', 'like', "%$texte%")
                ->orWhereHas('matiere', fn ($m) => $m->where('nom', 'like', "%$texte%"))))
            ->when($filtres['classe_id'] ?? null, fn ($q, $id) => $q->where('classe_id', $id))
            ->when($filtres['periode'] ?? null, fn ($q, $p) => $q->where('periode', $p))
            ->when(($filtres['quand'] ?? null) === 'a_venir', fn ($q) => $q->whereDate('date_evaluation', '>=', today()))
            ->when(($filtres['quand'] ?? null) === 'passees', fn ($q) => $q->whereDate('date_evaluation', '<', today()))
            ->orderByDesc('date_evaluation')->orderByDesc('id')
            ->paginate(\App\Support\Pagination::parPage())->withQueryString();

        $notes = Note::statistiquesSur20(Note::query()->whereIn('evaluation_id', (clone $base)->select('id')));

        return view('enseignant.evaluations', [
            'evaluations' => $evaluations,
            'classes' => $this->mesClasses(),
            'filtres' => $filtres,
            'stats' => [
                'total' => (clone $base)->count(),
                'a_venir' => (clone $base)->whereDate('date_evaluation', '>=', today())->count(),
                'sans_notes' => (clone $base)->whereDate('date_evaluation', '<', today())->doesntHave('notes')->count(),
                'moyenne' => $notes['total'] ? $notes['moyenne_generale'] : null,
            ],
        ]);
    }

    /**
     * Formulaire de création d'une évaluation
     */
    public function create(Request $request)
    {
        $evaluation = new Evaluation([
            'date_evaluation' => today(),
            'coefficient' => 1,
            'bareme' => 20,
            'classe_id' => $request->integer('classe_id') ?: null,
            'periode' => \App\Models\Etablissement::courant()->periodeActuelle(),
        ]);

        return view('enseignant.evaluations-formulaire', ['evaluation' => $evaluation] + $this->listes());
    }

    /** Classes de l'enseignant (par ses affectations). */
    private function mesClasses()
    {
        return Classe::query()->whereIn('id', EnseignantMatiereClasse::query()->where('enseignant_id', $this->enseignant->id)->select('classe_id'))
            ->orderBy('nom')->get();
    }

    /** Listes du formulaire : classes, matières et l'année active. */
    private function listes(): array
    {
        return [
            'classes' => $this->mesClasses(),
            'matieres' => Matiere::query()->whereIn('id', EnseignantMatiereClasse::query()->where('enseignant_id', $this->enseignant->id)->select('matiere_id'))
                ->orderBy('nom')->get(),
            'anneeScolaireActive' => AnneeScolaire::query()->where('active', true)->first(),
            'anneesScolaires' => AnneeScolaire::query()->orderByDesc('date_debut')->get(),
        ];
    }

    /**
     * Enregistre une nouvelle évaluation
     */
    public function store(Request $request)
    {
        $request->validate([
            'nom' => 'required|string|max:255',
            'classe_id' => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
            'type' => 'required|in:' . implode(',', array_keys(Evaluation::getTypesForEnseignant())),
            'periode' => ['required', 'string', \Illuminate\Validation\Rule::in(\App\Models\Etablissement::courant()->periodes())],
            'date_evaluation' => 'required|date',
            'coefficient' => 'required|numeric|min:0.5|max:10',
            'bareme' => 'required|numeric|min:1|max:100',
            'description' => 'nullable|string',
            'annee_scolaire_id' => 'required|exists:annee_scolaires,id',
        ]);

        // Vérifier que l'enseignant a bien accès à cette classe et matière
        $acces = EnseignantMatiereClasse::query()->where('enseignant_id', $this->enseignant->id)
            ->where('classe_id', $request->classe_id)
            ->where('matiere_id', $request->matiere_id)
            ->exists();

        if (!$acces) {
            return back()->withErrors(['error' => "Vous n'êtes pas autorisé à créer une évaluation pour cette classe et matière."])->withInput();
        }

        Evaluation::create([
            'enseignant_id' => $this->enseignant->id,
            'classe_id' => $request->classe_id,
            'matiere_id' => $request->matiere_id,
            'annee_scolaire_id' => $request->annee_scolaire_id,
            'type' => $request->type,
            'nom' => $request->nom,
            'description' => $request->description,
            'date_evaluation' => $request->date_evaluation,
            'coefficient' => $request->coefficient,
            'bareme' => $request->bareme,
            'periode' => $request->periode,
        ]);

        return redirect()->route('enseignant.evaluations.index')
            ->with('success', 'Évaluation créée avec succès.');
    }

    /**
     * Affiche les détails d'une évaluation
     */
    public function show($id)
    {
        $evaluation = Evaluation::query()->where('enseignant_id', $this->enseignant->id)
            ->with(['classe', 'matiere', 'notes.eleve'])
            ->findOrFail($id);

        $notes = $evaluation->notesSur20();
        $inscrits = \App\Models\Inscription::query()->actives()->where('classe_id', $evaluation->classe_id)
            ->with('eleve')->get()->pluck('eleve')->filter();
        $notesTriees = $evaluation->notes->sortBy(fn ($n) => mb_strtolower(($n->eleve?->nom ?? '') . ' ' . ($n->eleve?->prenom ?? '')));

        return view('enseignant.evaluations-show', [
            'evaluation' => $evaluation,
            'notes' => $notesTriees,
            'sansNote' => $inscrits->whereNotIn('id', $evaluation->notes->pluck('eleve_id'))->sortBy('nom')->values(),
            'repartition' => \App\Support\Statistiques::repartitionNotes(Note::query()->where('evaluation_id', $evaluation->id)),
            'stats' => [
                'inscrits' => $inscrits->count(),
                'notes_saisies' => $evaluation->notes->count(),
                'moyenne' => $notes->avg(),
                'note_min' => $notes->min(),
                'note_max' => $notes->max(),
                'taux_reussite' => $evaluation->tauxReussite(),
            ],
        ]);
    }

    /**
     * Affiche le formulaire d'édition
     */
    public function edit($id)
    {
        $evaluation = Evaluation::query()->where('enseignant_id', $this->enseignant->id)->findOrFail($id);

        return view('enseignant.evaluations-formulaire', ['evaluation' => $evaluation] + $this->listes());
    }

    /**
     * Met à jour une évaluation
     */
    public function update(Request $request, $id)
    {
        $evaluation = Evaluation::query()->where('enseignant_id', $this->enseignant->id)->findOrFail($id);

        $donnees = $request->validate([
            'nom' => 'required|string|max:255',
            'classe_id' => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
            'type' => 'required|in:' . implode(',', array_keys(Evaluation::getTypesForEnseignant())),
            'periode' => ['required', 'string', \Illuminate\Validation\Rule::in(\App\Models\Etablissement::courant()->periodes())],
            'date_evaluation' => 'required|date',
            'coefficient' => 'required|numeric|min:0.5|max:10',
            'bareme' => 'required|numeric|min:1|max:100',
            'description' => 'nullable|string',
        ]);

        if (!$this->enseignant->enseigneEn((int) $donnees['classe_id'], (int) $donnees['matiere_id'])) {
            return back()->withErrors(['error' => "Vous n'êtes pas autorisé à placer une évaluation dans cette classe et cette matière."])->withInput();
        }

        $plusHaute = (float) $evaluation->notes()->max('note');

        if ($plusHaute > (float) $donnees['bareme']) {
            return back()->withErrors(['bareme' => "Une note de $plusHaute est déjà saisie : le barème ne peut pas être plus bas."])->withInput();
        }

        $evaluation->update($donnees);

        return redirect()->route('enseignant.evaluations.index')
            ->with('success', 'Évaluation mise à jour avec succès.');
    }

    /**
     * Supprime une évaluation
     */
    public function destroy($id)
    {
        $evaluation = Evaluation::query()->where('enseignant_id', $this->enseignant->id)->findOrFail($id);
        
        // Vérifier s'il y a des notes associées
        if ($evaluation->notes()->count() > 0) {
            return redirect()->route('enseignant.evaluations.index')
                ->with('error', 'Impossible de supprimer cette évaluation car des notes y sont associées.');
        }

        $evaluation->delete();

        return redirect()->route('enseignant.evaluations.index')
            ->with('success', 'Évaluation supprimée avec succès.');
    }

    /**
     * Duplique une évaluation
     */
    public function duplicate($id)
    {
        $evaluation = Evaluation::query()->where('enseignant_id', $this->enseignant->id)->findOrFail($id);
        
        $nouvelleEvaluation = $evaluation->replicate();
        $nouvelleEvaluation->nom = $nouvelleEvaluation->nom . ' (copie)';
        $nouvelleEvaluation->date_evaluation = now()->addDays(7);
        $nouvelleEvaluation->save();

        return redirect()->route('enseignant.evaluations.index')
            ->with('success', 'Évaluation dupliquée avec succès.');
    }

    /**
     * Ancienne page de statistiques : tout est maintenant sur la page de l'évaluation.
     */
    public function statistiques($id)
    {
        $evaluation = Evaluation::query()->where('enseignant_id', $this->enseignant->id)->findOrFail($id);

        return redirect()->route('enseignant.evaluations.show', $evaluation);
    }
}