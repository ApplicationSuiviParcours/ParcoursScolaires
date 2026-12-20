<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Bulletin;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\AnneeScolaire;
use App\Models\Note;
use App\Models\Matiere;
use App\Models\Inscription;
use App\Services\CalculBulletinService;
use App\Services\NotificationService;

class BulletinController extends Controller
{
    /** Appréciations automatiques, par moyenne minimale */
    private const APPRECIATIONS = [
        16 => "Excellent travail, félicitations !",
        14 => "Très bien, continuez ainsi !",
        12 => "Bien, peut mieux faire.",
        10 => "Passable, des efforts sont nécessaires.",
        0 => "Insuffisant, un travail plus soutenu est requis.",
    ];

    protected NotificationService $notificationService;

    protected CalculBulletinService $calcul;

    public function __construct(NotificationService $notificationService, CalculBulletinService $calcul)
    {
        $this->notificationService = $notificationService;
        $this->calcul = $calcul;
    }
    /**
     * Affiche la liste des bulletins avec filtres
     */
    public function index(Request $request)
    {
        $query = Bulletin::with(['eleve', 'classe', 'anneeScolaire']);

        // Filtre par année scolaire
        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', $request->annee_scolaire_id);
        }

        // Filtre par classe
        if ($request->filled('classe_id')) {
            $query->where('classe_id', $request->classe_id);
        }

        // Filtre par période
        if ($request->filled('periode')) {
            $query->where('periode', $request->periode);
        }

        // Filtre par élève
        if ($request->filled('eleve_id')) {
            $query->where('eleve_id', $request->eleve_id);
        }

        // Recherche par nom d'élève
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('eleve', function($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhere('matricule', 'like', "%{$search}%");
            });
        }

        // Statistiques
        $stats = [
            'total' => Bulletin::count(),
            'par_periode' => Bulletin::select('periode', DB::raw('count(*) as total'))
                ->groupBy('periode')
                ->pluck('total', 'periode')
                ->toArray(),
            'moyenne_generale' => round(Bulletin::avg('moyenne_generale') ?? 0, 2),
            'admis' => Bulletin::where('moyenne_generale', '>=', 10)->count(),
        ];

        $bulletins = $query->orderBy('date_bulletin', 'desc')
                          ->orderBy('created_at', 'desc')
                          ->paginate(15)
                          ->withQueryString();

        // Données pour les filtres
        $anneeScolaires = AnneeScolaire::orderBy('nom', 'desc')->get();
        $classes = Classe::orderBy('nom')->get();
        $periodes = \App\Models\Etablissement::courant()->periodes();

        return view('admin.bulletins.index', compact(
            'bulletins', 
            'anneeScolaires', 
            'classes', 
            'periodes',
            'stats'
        ));
    }

    /**
     * Show the form for generating bulletins.
     */
    public function generate()
    {
        $anneeScolaires = AnneeScolaire::orderBy('nom', 'desc')->get();
        $classes = Classe::with(['inscriptions' => function($q) {
            $q->whereIn('statut', ['inscrit', 'active', '1', 1, true]);
        }])->get();
        
        return view('admin.bulletins.generate', compact('anneeScolaires', 'classes'));
    }

    /**
     * Generate bulletins for a class and period.
     */
    public function generateStore(Request $request)
    {
        $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'annee_scolaire_id' => 'required|exists:annee_scolaires,id',
            'periode' => ['required', 'string', \Illuminate\Validation\Rule::in(\App\Models\Etablissement::courant()->periodes())],
            'date_bulletin' => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            $classe = Classe::findOrFail($request->classe_id);
            $anneeScolaire = AnneeScolaire::findOrFail($request->annee_scolaire_id);
            
            // Récupérer tous les élèves de la classe pour cette année
            $inscriptions = Inscription::where('classe_id', $request->classe_id)
                ->where('annee_scolaire_id', $request->annee_scolaire_id)
                ->whereIn('statut', ['inscrit', 'active', '1', 1, true])
                ->with('eleve')
                ->get()
                // Un élève inscrit deux fois dans la classe ne compte qu'une fois dans l'effectif
                ->unique('eleve_id');

            if ($inscriptions->isEmpty()) {
                return back()
                    ->withInput()
                    ->with('error', 'Aucun élève inscrit dans cette classe pour l\'année sélectionnée.');
            }

            $bulletinsCreated = 0;
            $bulletinsUpdated = 0;
            $effectifClasse = $inscriptions->count();

            foreach ($inscriptions as $inscription) {
                $resultat = $this->calcul->pourEleve(
                    $inscription->eleve_id,
                    $classe->id,
                    $anneeScolaire->id,
                    $request->periode
                );
                $moyenneGenerale = $resultat['moyenne'] ?? 0;

                $bulletin = Bulletin::firstOrNew([
                    'eleve_id' => $inscription->eleve_id,
                    'classe_id' => $classe->id,
                    'annee_scolaire_id' => $anneeScolaire->id,
                    'periode' => $request->periode,
                ]);

                $bulletin->exists ? $bulletinsUpdated++ : $bulletinsCreated++;

                $bulletin->fill([
                    'moyenne_generale' => $moyenneGenerale,
                    'effectif_classe' => $effectifClasse,
                    'date_bulletin' => $request->date_bulletin,
                ]);

                // Ne jamais écraser une appréciation rédigée à la main
                if (!$bulletin->appreciation_generale
                    || in_array($bulletin->appreciation_generale, self::APPRECIATIONS, true)) {
                    $bulletin->appreciation_generale = $this->getAppreciation($moyenneGenerale);
                }

                $bulletin->save();
            }

            // Calculer les rangs après avoir créé tous les bulletins
            $this->calculerRangs($request->classe_id, $request->annee_scolaire_id, $request->periode);

            DB::commit();

            $message = [];
            if ($bulletinsCreated > 0) {
                $message[] = "{$bulletinsCreated} bulletin(s) créé(s)";
            }
            if ($bulletinsUpdated > 0) {
                $message[] = "{$bulletinsUpdated} bulletin(s) mis à jour";
            }

            return redirect()
                ->route('admin.bulletins.index')
                ->with('success', implode(' — ', $message) . ' avec succès. Vérifiez-les, puis publiez-les pour que les familles les voient.');

        } catch (\Exception $e) {
            DB::rollBack();
            
            return back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la génération des bulletins : ' . $e->getMessage());
        }
    }

    /**
     * Publie ou dépublie tous les bulletins d'une classe pour une période.
     */
    public function publicationClasse(Request $request)
    {
        $donnees = $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'annee_scolaire_id' => 'required|exists:annee_scolaires,id',
            'periode' => 'required|string',
            'action' => 'required|in:publier,depublier',
        ]);

        $bulletins = Bulletin::where('classe_id', $donnees['classe_id'])
            ->where('annee_scolaire_id', $donnees['annee_scolaire_id'])
            ->where('periode', $donnees['periode'])
            ->with('eleve')
            ->get();

        if ($bulletins->isEmpty()) {
            return back()->with('error', 'Aucun bulletin pour cette classe et cette période. Générez-les d\'abord.');
        }

        return back()->with('success', $this->changerPublication($bulletins, $donnees['action'] === 'publier'));
    }

    /**
     * Publie ou dépublie un seul bulletin.
     */
    public function publication(Bulletin $bulletin)
    {
        return back()->with('success', $this->changerPublication(collect([$bulletin]), !$bulletin->isPublished()));
    }

    private function changerPublication($bulletins, bool $publier): string
    {
        $aModifier = $bulletins->filter(fn (Bulletin $b) => $b->isPublished() !== $publier);
        $notifies = 0;

        foreach ($aModifier as $bulletin) {
            $bulletin->update(['status' => $publier ? 'publie' : 'brouillon']);

            if ($publier) {
                $notifies += $this->notificationService->notifierParentsDeBulletin($bulletin);
            }
        }

        return $publier
            ? "{$aModifier->count()} bulletin(s) publié(s), {$notifies} parent(s) notifié(s)."
            : "{$aModifier->count()} bulletin(s) repassé(s) en brouillon.";
    }

    /**
     * Calcule les rangs pour tous les bulletins d'une classe/période
     */
    private function calculerRangs($classeId, $anneeScolaireId, $periode)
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

    /**
     * Display the specified bulletin - DEBUG VERSION
     */
    public function showDebug(Bulletin $bulletin)
    {
        $bulletin->load([
            'eleve',
            'classe',
            'anneeScolaire'
        ]);

        // Debug: Afficher les infos du bulletin
        $debugInfo = [
            'bulletin_id' => $bulletin->id,
            'eleve_id' => $bulletin->eleve_id,
            'classe_id' => $bulletin->classe_id,
            'annee_scolaire_id' => $bulletin->annee_scolaire_id,
            'periode' => $bulletin->periode,
        ];

        // Récupérer les notes avec debug
        $notes = Note::where('eleve_id', $bulletin->eleve_id)
            ->whereHas('evaluation', function($q) use ($bulletin) {
                $q->where('annee_scolaire_id', $bulletin->annee_scolaire_id)
                  ->where('classe_id', $bulletin->classe_id)
                  ->where('periode', $bulletin->periode);
            })
            ->with(['evaluation.matiere', 'evaluation.classe'])
            ->get();
        
        $debugInfo['notes_count'] = $notes->count();
        
        // Afficher les détails de chaque note
        $notesDetails = [];
        foreach ($notes as $note) {
            $notesDetails[] = [
                'note_id' => $note->id,
                'note_value' => $note->note,
                'evaluation_id' => $note->evaluation_id,
                'evaluation_periode' => $note->evaluation?->periode,
                'evaluation_classe_id' => $note->evaluation?->classe_id,
                'matiere_id' => $note->evaluation?->matiere_id,
                'matiere_nom' => $note->evaluation?->matiere?->nom,
            ];
        }
        
        $debugInfo['notes_details'] = $notesDetails;

        return response()->json($debugInfo);
    }

    /**
     * Display the specified bulletin.
     */
    public function show(Bulletin $bulletin)
    {
        $bulletin->load([
            'eleve',
            'classe',
            'anneeScolaire'
        ]);

        $resultat = $this->calcul->pourBulletin($bulletin);
        $notesParMatiere = $resultat['matieres'];
        
        // Statistiques
        $stats = [
            'total_notes' => $resultat['nombre_notes'],
            'moyenne' => $bulletin->moyenne_generale,
            'rang' => $bulletin->rang,
            'effectif' => $bulletin->effectif_classe,
            'mention' => $bulletin->mention,
            'est_admis' => $bulletin->est_admis,
        ];

        return view('admin.bulletins.show', compact('bulletin', 'notesParMatiere', 'stats'));
    }

    /**
     * Show the form for editing the specified bulletin.
     */
    public function edit(Bulletin $bulletin)
    {
        $bulletin->load(['eleve', 'classe', 'anneeScolaire', 'notesBulletin']);
        
        $periodes = \App\Models\Etablissement::courant()->periodes();
        
        return view('admin.bulletins.edit', compact('bulletin', 'periodes'));
    }

    /**
     * Update the specified bulletin in storage.
     */
    public function update(Request $request, Bulletin $bulletin)
    {
        $request->validate([
            'periode' => 'required|string',
            'moyenne_generale' => 'required|numeric|min:0|max:20',
            'rang' => 'nullable|integer|min:1',
            'appreciation_generale' => 'nullable|string|max:500',
            'date_bulletin' => 'required|date',
        ]);

        try {
            $bulletin->update([
                'periode' => $request->periode,
                'moyenne_generale' => $request->moyenne_generale,
                'rang' => $request->rang,
                'appreciation_generale' => $request->appreciation_generale,
                'date_bulletin' => $request->date_bulletin,
            ]);

            return redirect()
                ->route('admin.bulletins.show', $bulletin)
                ->with('success', 'Bulletin mis à jour avec succès.');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la mise à jour du bulletin.');
        }
    }

    /**
     * Remove the specified bulletin from storage.
     */
    public function destroy(Bulletin $bulletin)
    {
        try {
            // Supprimer les associations avec les notes (si nécessaire)
            $bulletin->notesBulletin()->detach();
            
            $bulletin->delete();

            return redirect()
                ->route('admin.bulletins.index')
                ->with('success', 'Bulletin supprimé avec succès.');

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Une erreur est survenue lors de la suppression du bulletin.');
        }
    }

    /**
     * Get appreciation based on average.
     */
    private function getAppreciation($moyenne)
    {
        foreach (self::APPRECIATIONS as $seuil => $texte) {
            if ($moyenne >= $seuil) return $texte;
        }
    }

    /**
     * API: Obtenir les statistiques rapides
     */
    public function getQuickStats()
    {
        $stats = [
            'total' => Bulletin::count(),
            'moyenne_generale' => round(Bulletin::avg('moyenne_generale') ?? 0, 2),
            'admis' => Bulletin::where('moyenne_generale', '>=', 10)->count(),
            'par_periode' => Bulletin::select('periode', DB::raw('count(*) as total'))
                ->groupBy('periode')
                ->get(),
        ];

        return response()->json($stats);
    }

    /**
     * API: Obtenir les bulletins pour un élève
     */
    public function getForEleve(Eleve $eleve)
    {
        $bulletins = $eleve->bulletins()
            ->with(['classe', 'anneeScolaire'])
            ->orderBy('date_bulletin', 'desc')
            ->get();

        return response()->json($bulletins);
    }

    /**
     * Imprimer un bulletin
     */
    /**
     * Imprimer un bulletin
     */
    public function print(Bulletin $bulletin)
    {
        // Charger les relations de base
        $bulletin->load(['eleve', 'classe', 'anneeScolaire']);

        $resultat = $this->calcul->pourBulletin($bulletin);
        $notesParMatiere = $resultat['matieres'];
        $totalPoints = $resultat['total_points'];
        $totalCoeffs = $resultat['total_coefficients'];
        $moyenneGenerale = $bulletin->moyenne_generale ?? $resultat['moyenne'] ?? 0;

        return view('admin.bulletins.print', compact(
            'bulletin', 
            'notesParMatiere', 
            'moyenneGenerale', 
            'totalPoints', 
            'totalCoeffs'
        ));
    }
}
