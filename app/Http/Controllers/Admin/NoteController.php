<?php

namespace App\Http\Controllers\Admin;

use App\Services\CalculBulletinService;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Str;
use App\Services\ImportNotesService;
use App\Exports\TableauExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Note;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\AnneeScolaire;
use App\Models\Matiere;
use App\Models\Evaluation;
use App\Models\Inscription;

class NoteController extends Controller
{
    /**
     * Affiche la liste des notes avec filtres
     */
    public function index(Request $request)
    {
        $query = Note::query()->with(['eleve', 'evaluation.matiere', 'evaluation.classe', 'evaluation.anneeScolaire']);

        // Filtre par année scolaire (via l'évaluation)
        if ($request->filled('annee_scolaire_id')) {
            $query->whereHas('evaluation', function($q) use ($request) {
                $q->where('annee_scolaire_id', $request->annee_scolaire_id);
            });
        }

        // Filtre par classe (via l'évaluation)
        if ($request->filled('classe_id')) {
            $query->whereHas('evaluation', function($q) use ($request) {
                $q->where('classe_id', $request->classe_id);
            });
        }

        // Filtre par élève
        if ($request->filled('eleve_id')) {
            $query->where('eleve_id', $request->eleve_id);
        }

        if ($request->filled('evaluation_id')) {
            $query->where('evaluation_id', $request->evaluation_id);
        }

        if ($request->filled('search')) {
            $mot = $request->search;
            $query->whereHas('eleve', fn ($q) => $q->where(fn ($q) => $q->where('nom', 'like', "%{$mot}%")
                ->orWhere('prenom', 'like', "%{$mot}%")->orWhere('matricule', 'like', "%{$mot}%")));
        }

        // Filtre par matière (via l'évaluation)
        if ($request->filled('matiere_id')) {
            $query->whereHas('evaluation', function($q) use ($request) {
                $q->where('matiere_id', $request->matiere_id);
            });
        }

        // Filtre par type d'évaluation
        if ($request->filled('type_evaluation')) {
            $query->whereHas('evaluation', function($q) use ($request) {
                $q->where('type', $request->type_evaluation);
            });
        }

        // Filtre par note (min/max)
        if ($request->filled('note_min')) {
            $query->whereRaw(Note::SQL_SUR_20 . ' >= ' . (float) $request->note_min);
        }
        if ($request->filled('note_max')) {
            $query->whereRaw(Note::SQL_SUR_20 . ' <= ' . (float) $request->note_max);
        }

        // Filtre par date d'évaluation
        if ($request->filled('date_debut')) {
            $query->whereHas('evaluation', function($q) use ($request) {
                $q->whereDate('date_evaluation', '>=', $request->date_debut);
            });
        }
        if ($request->filled('date_fin')) {
            $query->whereHas('evaluation', function($q) use ($request) {
                $q->whereDate('date_evaluation', '<=', $request->date_fin);
            });
        }

        // Statistiques des notes filtrées
        $stats = Note::statistiquesSur20($query);

        $notes = $query->orderBy('created_at', 'desc')
                      ->paginate(\App\Support\Pagination::parPage())
                      ->withQueryString();

        // Données pour les filtres
        $anneeScolaires = AnneeScolaire::query()->orderBy('nom', 'desc')->get();
        $classes = Classe::query()->orderBy('nom')->get();
        $matieres = Matiere::query()->orderBy('nom')->get();
        $typesEvaluation = Evaluation::getTypesForAdmin();

        return view('admin.notes.index', compact(
            'notes', 
            'anneeScolaires', 
            'classes', 
            'matieres',
            'typesEvaluation',
            'stats'
        ));
    }

    /**
     * Affiche les notes par classe (tableau de notes)
     */
    public function byClasse(Request $request)
    {
        $classeId = $request->get('classe_id');
        $anneeScolaireId = $request->get('annee_scolaire_id') ?: AnneeScolaire::query()->where('active', true)->value('id');
        $periode = $request->get('periode', \App\Models\Etablissement::courant()->periodes()[0]);
        $typeEvaluation = $request->get('type_evaluation');

        $anneeScolaires = AnneeScolaire::query()->orderBy('date_debut', 'desc')->get();
        $classes = Classe::query()->orderBy('nom')->get();
        $typesEvaluation = Evaluation::getTypesForAdmin();
        $periodes = \App\Models\Etablissement::courant()->periodes();
        
        $eleves = [];
        $evaluations = [];
        $notesMatrice = [];
        $moyennes = [];
        $calcul = app(CalculBulletinService::class);
        $stats = [];
        
        if ($classeId && $anneeScolaireId) {
            // Récupérer les élèves de la classe
            $eleveIds = Inscription::where('classe_id', $classeId)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->whereIn('statut', ['inscrit', 'active', '1', 1, true])
                ->pluck('eleve_id');
            
            $eleves = Eleve::whereIn('id', $eleveIds)
                ->orderBy('nom')
                ->orderBy('prenom')
                ->get();
            
            // Récupérer les évaluations pour cette classe/période
            $evaluationsQuery = Evaluation::query()->where('classe_id', $classeId)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->where('periode', $periode)
                ->with(['matiere']);
            
            if ($typeEvaluation) {
                $evaluationsQuery->where('type', $typeEvaluation);
            }
            
            $evaluations = $evaluationsQuery->orderBy('date_evaluation')->get();
            
            // Construire la matrice des notes (une seule requête)
            $toutes = Note::query()->whereIn('evaluation_id', $evaluations->pluck('id'))->whereIn('eleve_id', $eleves->pluck('id'))->get()
                ->keyBy(fn ($n) => $n->eleve_id . '-' . $n->evaluation_id);
            foreach ($eleves as $eleve) {
                foreach ($evaluations as $evaluation) {
                    $note = $toutes[$eleve->id . '-' . $evaluation->id] ?? null;

                    $note?->setRelation('evaluation', $evaluation);
                    $notesMatrice[$eleve->id][$evaluation->id] = $note;
                }
                $moyennes[$eleve->id] = $calcul->moyenneGenerale(collect($notesMatrice[$eleve->id] ?? [])->filter()->values());
            }
            
            // Statistiques par matière
            foreach ($evaluations->groupBy('matiere_id') as $matiereId => $evaluationsMatiere) {
                $matiere = $evaluationsMatiere->first()->matiere;
                $notesMatiere = Note::query()->with('evaluation')->whereIn('evaluation_id', $evaluationsMatiere->pluck('id'))
                    ->get();
                
                $stats[$matiereId] = [
                    'matiere' => $matiere,
                    'moyenne' => round($notesMatiere->avg('note_sur_20') ?? 0, 2),
                    'min' => round($notesMatiere->min('note_sur_20') ?? 0, 2),
                    'max' => round($notesMatiere->max('note_sur_20') ?? 0, 2),
                    'count' => $notesMatiere->count(),
                    'reussites' => $notesMatiere->where('note_sur_20', '>=', \App\Models\Etablissement::courant()->seuil_sur20)->count(),
                ];
            }
        }

        return view('admin.notes.by-classe', compact(
            'classes', 
            'anneeScolaires', 
            'eleves', 
            'evaluations',
            'notesMatrice',
            'moyennes',
            'stats',
            'classeId', 
            'anneeScolaireId', 
            'periode',
            'typeEvaluation',
            'typesEvaluation',
            'periodes'
        ));
    }

    /**
     * Affiche les notes d'un élève
     */
    public function byEleve(Request $request, Eleve $eleve)
    {
        $anneeScolaireId = $request->get('annee_scolaire_id');
        $periode = $request->get('periode');
        $matiereId = $request->get('matiere_id');
        
        $anneeScolaires = AnneeScolaire::query()->orderBy('nom', 'desc')->get();
        $periodes = \App\Models\Etablissement::courant()->periodes();
        $matieres = Matiere::query()->orderBy('nom')->get();
        
        $query = Note::query()->where('notes.eleve_id', $eleve->id)
            ->leftJoin('evaluations', 'notes.evaluation_id', '=', 'evaluations.id')
            ->select('notes.*')
            ->with(['evaluation.matiere', 'evaluation.classe']);
        
        if ($anneeScolaireId) {
            $query->where('evaluations.annee_scolaire_id', $anneeScolaireId);
        }
        
        if ($periode) {
            $query->where('evaluations.periode', $periode);
        }
        
        if ($matiereId) {
            $query->where('evaluations.matiere_id', $matiereId);
        }
        
        $notes = $query->orderBy('evaluations.date_evaluation', 'desc')
                      ->get()
                      ->groupBy(function($note) {
                          return $note->evaluation->matiere->nom ?? 'Sans matière';
                      });

        // Statistiques de l'élève
        $toutes = $notes->flatten(1);
        $reussites = $toutes->where('note_sur_20', '>=', \App\Models\Etablissement::courant()->seuil_sur20)->count();
        $stats = [
            'total_notes' => $toutes->count(),
            'moyenne_generale' => app(CalculBulletinService::class)->moyenneGenerale($toutes) ?? 0,
            'note_max' => $toutes->max('note_sur_20') ?? 0,
            'note_min' => $toutes->min('note_sur_20') ?? 0,
            'reussites' => $reussites,
            'echecs' => $toutes->count() - $reussites,
        ];

        return view('admin.notes.by-eleve', compact(
            'eleve', 
            'notes', 
            'anneeScolaires',
            'periodes',
            'matieres',
            'anneeScolaireId',
            'periode',
            'matiereId',
            'stats'
        ));
    }

    /**
     * Affiche le formulaire de création de note
     */
    public function create()
    {
        $note = new Note(request()->only(['evaluation_id', 'eleve_id']));

        $evaluations = Evaluation::query()->with(['classe', 'matiere'])->orderBy('date_evaluation', 'desc')->get()
            ->map(fn ($e) => ['id' => $e->id, 'classe' => $e->classe_id, 'bareme' => (float) ($e->bareme ?: 20),
                'libelle' => $e->nom . ' · ' . ($e->classe?->nom ?? '?') . ' · ' . $e->date_evaluation?->format('d/m/Y')]);

        // Chaque élève avec ses classes actives, pour ne proposer que ceux de la classe évaluée
        $eleves = Eleve::query()->with(['inscriptions' => fn ($q) => $q->actives()])->orderBy('nom')->orderBy('prenom')->get()
            ->map(fn ($e) => ['id' => $e->id, 'libelle' => $e->nom . ' ' . $e->prenom . ' · ' . $e->matricule, 'classes' => $e->inscriptions->pluck('classe_id')->values()]);

        return view('admin.notes.formulaire', compact('note', 'evaluations', 'eleves'));
    }

    /**
     * Enregistre une nouvelle note
     */
    public function store(Request $request)
    {
        $request->validate([
            'eleve_id' => 'required|exists:eleves,id',
            'evaluation_id' => 'required|exists:evaluations,id',
            'note' => 'required|numeric|min:0|max:' . Evaluation::baremePour($request->evaluation_id),
            'observation' => 'nullable|string|max:500',
        ]);

        // Vérifier si une note existe déjà pour cet élève et cette évaluation
        $existingNote = Note::query()->where('eleve_id', $request->eleve_id)
            ->where('evaluation_id', $request->evaluation_id)
            ->first();

        if ($existingNote) {
            return back()
                ->withInput()
                ->with('error', 'Une note existe déjà pour cet élève et cette évaluation.');
        }

        try {
            Note::create([
                'eleve_id' => $request->eleve_id,
                'evaluation_id' => $request->evaluation_id,
                'note' => $request->note,
                'observation' => $request->observation,
            ]);

            return redirect()
                ->route('admin.evaluations.show', $request->evaluation_id)
                ->with('success', 'Note ajoutée avec succès.');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de l\'ajout de la note.');
        }
    }

    /**
     * Affiche les détails d'une note
     */
    public function show(Note $note)
    {
        // Une note se lit et se corrige au même endroit
        return redirect()->route('admin.notes.edit', $note);
    }

    /**
     * Affiche le formulaire d'édition d'une note
     */
    public function edit(Note $note)
    {
        $note->load(['eleve', 'evaluation.matiere', 'evaluation.classe']);

        return view('admin.notes.formulaire', ['note' => $note, 'evaluations' => collect(), 'eleves' => collect()]);
    }

    /**
     * Met à jour une note
     */
    public function update(Request $request, Note $note)
    {
        $request->validate([
            'note' => 'required|numeric|min:0|max:' . Evaluation::baremePour($note->evaluation_id),
            'observation' => 'nullable|string|max:500',
        ]);

        try {
            $note->update([
                'note' => $request->note,
                'observation' => $request->observation,
            ]);

            return redirect()
                ->route('admin.evaluations.show', $note->evaluation_id)
                ->with('success', 'Note mise à jour avec succès.');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la mise à jour.');
        }
    }

    /**
     * Supprime une note
     */
    public function destroy(Note $note)
    {
        try {
            // Vérifier si la note est utilisée dans un bulletin
            if ($note->est_dans_bulletin) {
                return back()->with('error', 'Impossible de supprimer cette note car elle est utilisée dans un bulletin.');
            }

            $note->delete();

            return back()
                ->with('success', 'Note supprimée avec succès.');

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Une erreur est survenue lors de la suppression.');
        }
    }

    /**
     * Formulaire d'import des notes d'une évaluation
     */
    public function import()
    {
        $evaluations = Evaluation::query()->with(['matiere', 'classe', 'anneeScolaire'])
            ->orderBy('date_evaluation', 'desc')
            ->get();

        return view('admin.notes.import', compact('evaluations'));
    }

    /**
     * Importe les notes depuis un fichier Excel ou CSV
     */
    public function importStore(Request $request, ImportNotesService $import)
    {
        $request->validate([
            'fichier' => 'required|file|mimes:csv,txt,xlsx,xls|max:2048',
            'evaluation_id' => 'required|exists:evaluations,id',
        ]);

        $evaluation = Evaluation::findOrFail($request->evaluation_id);

        try {
            $bilan = $import->importer($evaluation, $request->file('fichier'), $request->boolean('update_existing'));
        } catch (\PhpOffice\PhpSpreadsheet\Exception | \Maatwebsite\Excel\Exceptions\NoTypeDetectedException $e) {
            return back()->withInput()->withErrors(['fichier' => 'Ce fichier est illisible. Utilisez un fichier Excel ou CSV.']);
        }

        $message = "{$bilan['creees']} note(s) ajoutée(s), {$bilan['modifiees']} mise(s) à jour.";
        if ($bilan['conservees']) {
            $message .= " {$bilan['conservees']} note(s) déjà saisie(s) conservée(s).";
        }
        if ($bilan['sans_note']) {
            $message .= " {$bilan['sans_note']} élève(s) sans note dans le fichier.";
        }

        return redirect()
            ->route('admin.notes.by-classe', [
                'classe_id' => $evaluation->classe_id,
                'annee_scolaire_id' => $evaluation->annee_scolaire_id,
                'periode' => $evaluation->periode,
            ])
            ->with('success', $message);
    }

    /**
     * Modèle Excel à remplir, avec les élèves de la classe de l'évaluation
     */
    public function modeleImport(Request $request, ImportNotesService $import)
    {
        $request->validate(['evaluation_id' => 'required|exists:evaluations,id']);

        $evaluation = Evaluation::findOrFail($request->evaluation_id);
        $lignes = $import->eleves($evaluation)
            ->map(fn (Eleve $eleve) => [(string) $eleve->matricule, $eleve->nom, $eleve->prenom, null, null])
            ->all();

        return Excel::download(
            new TableauExport(['matricule', 'nom', 'prenom', 'note', 'observation'], $lignes),
            'modele-notes-' . $evaluation->id . '.xlsx'
        );
    }

    /**
     * Exporte en Excel les notes d'une classe pour une période
     */
    public function export(Request $request)
    {
        $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'annee_scolaire_id' => 'required|exists:annee_scolaires,id',
            'periode' => 'required|string',
        ]);

        $lignes = Note::query()
            ->whereHas('evaluation', fn ($q) => $q
                ->where('classe_id', $request->classe_id)
                ->where('annee_scolaire_id', $request->annee_scolaire_id)
                ->where('periode', $request->periode))
            ->with(['eleve', 'evaluation.matiere'])
            ->get()
            ->sortBy(fn (Note $note) => [$note->eleve?->nom, $note->eleve?->prenom, $note->evaluation->matiere?->nom, $note->evaluation->date_evaluation])
            ->map(fn (Note $note) => [
                (string) $note->eleve?->matricule,
                $note->eleve?->nom,
                $note->eleve?->prenom,
                $note->evaluation->matiere?->nom,
                $note->evaluation->nom,
                $note->evaluation->type_libelle,
                $note->evaluation->date_evaluation?->format('d/m/Y'),
                (float) ($note->evaluation->coefficient ?? 1),
                $note->note,
                (float) ($note->evaluation->bareme ?: 20),
                $note->note_sur_20,
                $note->observation,
            ])
            ->values()->all();

        $classe = Classe::findOrFail($request->classe_id);

        return Excel::download(
            new TableauExport(['Matricule', 'Nom', 'Prénom', 'Matière', 'Évaluation', 'Type', 'Date', 'Coefficient', 'Note', 'Barème', 'Note sur 20', 'Observation'], $lignes),
            Str::slug("notes {$classe->nom} {$request->periode}") . '.xlsx'
        );
    }

}