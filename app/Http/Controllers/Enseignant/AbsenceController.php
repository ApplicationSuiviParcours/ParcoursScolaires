<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Enseignant;
use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\Matiere;
use App\Models\Classe;
use App\Models\Inscription;
use App\Models\EnseignantMatiereClasse;
use App\Services\NotificationService;
use Carbon\Carbon;

class AbsenceController extends Controller
{
    protected $enseignant;
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;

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
     * Les absences des élèves de mes classes : chiffres, filtres et pages.
     */
    public function index(Request $request)
    {
        $eleveIds = $this->mesEleves();
        $filtres = $request->validate([
            'eleve' => 'nullable|string|max:100',
            'classe_id' => 'nullable|integer',
            'matiere_id' => 'nullable|integer',
            'statut' => 'nullable|in:justifie,non_justifie',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date',
        ]);

        $query = Absence::query()->with(['eleve', 'matiere'])->whereIn('eleve_id', $eleveIds)
            ->when($filtres['date_debut'] ?? null, fn ($q, $d) => $q->whereDate('date_absence', '>=', $d))
            ->when($filtres['date_fin'] ?? null, fn ($q, $d) => $q->whereDate('date_absence', '<=', $d))
            ->when($filtres['classe_id'] ?? null, fn ($q, $id) => $q->whereIn('eleve_id', Inscription::query()->actives()->where('classe_id', $id)->select('eleve_id')))
            ->when($filtres['matiere_id'] ?? null, fn ($q, $id) => $q->where('matiere_id', $id))
            ->when(($filtres['statut'] ?? null) === 'justifie', fn ($q) => $q->where('justifiee', true))
            ->when(($filtres['statut'] ?? null) === 'non_justifie', fn ($q) => $q->where('justifiee', false))
            ->when($filtres['eleve'] ?? null, fn ($q, $texte) => $q->whereHas('eleve', fn ($e) => $e->where(fn ($e) => $e
                ->where('nom', 'like', "%$texte%")->orWhere('prenom', 'like', "%$texte%")->orWhere('matricule', 'like', "%$texte%"))));

        $absences = $query->orderByDesc('date_absence')->orderByDesc('heure_debut')
            ->paginate(\App\Support\Pagination::parPage())->withQueryString();

        return view('enseignant.absences', [
            'absences' => $absences,
            'filtres' => array_filter($filtres),
            'classesEleves' => $this->classesDesEleves($absences->pluck('eleve_id')),
            'classes' => $this->mesClasses()->get(),
            'matieres' => $this->mesMatieres(),
            'statistiques' => $this->getStatistiques($eleveIds),
        ]);
    }

    /**
     * Signaler une absence hors appel (rattrapage) : un seul formulaire pour créer et modifier.
     */
    public function create(Request $request)
    {
        $absence = new Absence([
            'date_absence' => today(),
            'matiere_id' => $request->integer('matiere_id') ?: null,
        ]);

        return view('enseignant.absences-formulaire', $this->listes() + [
            'absence' => $absence,
            'classeChoisie' => $request->integer('classe_id') ?: null,
        ]);
    }

    /**
     * Enregistre une nouvelle absence
     */
    public function store(Request $request)
    {
        $request->validate([
            'eleve_id' => 'required|exists:eleves,id',
            'matiere_id' => 'required|exists:matieres,id',
            'date_absence' => \App\Services\AppelService::regleDate(),
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
            'motif' => 'nullable|string|max:255',
            'justifie' => 'sometimes|boolean'
        ], [
            'date_absence.after_or_equal' => 'Une absence ne peut être rattrapée que pour les ' . \App\Services\AppelService::JOURS_RATTRAPAGE . ' derniers jours.',
            'date_absence.before_or_equal' => 'Une absence ne peut pas être notée pour un jour qui n\'est pas encore arrivé.',
            'heure_fin.after' => 'L\'heure de fin doit être après l\'heure de début.'
        ]);

        if (!$this->enseignant->enseigneA((int) $request->eleve_id, (int) $request->matiere_id)) {
            return back()->withErrors(['eleve_id' => "Vous n'enseignez pas cette matière à cet élève."])->withInput();
        }

        $annee = AnneeScolaire::query()->where('active', true)->first();

        if (!$annee) {
            return back()->withErrors(['error' => "Aucune année scolaire n'est active dans votre établissement."])->withInput();
        }

        // Vérifier si une absence existe déjà pour cette période
        $existe = Absence::query()->where('eleve_id', $request->eleve_id)
            ->where('date_absence', $request->date_absence)
            ->where(function($q) use ($request) {
                $q->where(function($q) use ($request) {
                    $q->where('heure_debut', '<=', $request->heure_debut)
                      ->where('heure_fin', '>=', $request->heure_debut);
                })->orWhere(function($q) use ($request) {
                    $q->where('heure_debut', '<=', $request->heure_fin)
                      ->where('heure_fin', '>=', $request->heure_fin);
                });
            })
            ->exists();

        if ($existe) {
            return back()->withErrors(['error' => 'Une absence existe déjà pour cette période.'])->withInput();
        }

        // Créer l'absence (SANS nombre_heures)
        try {
            $absence = Absence::create([
                'eleve_id'          => $request->eleve_id,
                'matiere_id'        => $request->matiere_id,
                'date_absence'      => $request->date_absence,
                'heure_debut'       => $request->heure_debut,
                'heure_fin'         => $request->heure_fin,
                'motif'             => $request->motif,
                'justifiee'         => $request->has('justifie'),
                'annee_scolaire_id' => $annee->id,
            ]);

            // ✅ Notifier les parents de l'élève
            $absence->load(['eleve', 'matiere']);
            $this->notificationService->notifierParentsDeAbsence($absence);

            return redirect()->route('enseignant.absences.index')
                ->with('success', 'Absence enregistrée avec succès. Les parents ont été notifiés.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Une erreur est survenue lors de l\'enregistrement.'])->withInput();
        }
    }

    /**
     * Le détail d'une absence est sa page de modification.
     */
    public function show($id)
    {
        return redirect()->route('enseignant.absences.edit', $this->absenceAccessible($id)->id);
    }

    public function edit($id)
    {
        $absence = $this->absenceAccessible($id)->load(['eleve', 'matiere']);

        return view('enseignant.absences-formulaire', $this->listes() + ['absence' => $absence, 'classeChoisie' => null]);
    }

    /**
     * Met à jour une absence
     */
    public function update(Request $request, $id)
    {
        $absence = $this->absenceAccessible($id);

        $request->validate([
            'eleve_id' => 'required|exists:eleves,id',
            'matiere_id' => 'required|exists:matieres,id',
            'date_absence' => 'required|date',
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
            'motif' => 'nullable|string|max:255',
            'justifie' => 'sometimes|boolean'
        ]);

        if (!$this->enseignant->enseigneA((int) $request->eleve_id, (int) $request->matiere_id)) {
            return back()->withErrors(['eleve_id' => "Vous n'enseignez pas cette matière à cet élève."])->withInput();
        }

        $absence->update([
            'eleve_id' => $request->eleve_id,
            'matiere_id' => $request->matiere_id,
            'date_absence' => $request->date_absence,
            'heure_debut' => $request->heure_debut,
            'heure_fin' => $request->heure_fin,
            'motif' => $request->motif,
            'justifiee' => $request->has('justifie'), // ← CORRIGÉ: 'justifiee' au lieu de 'justifie'
        ]);

        return redirect()->route('enseignant.absences.index')
            ->with('success', 'Absence mise à jour avec succès.');
    }

    /**
     * Supprime une absence (une erreur d'appel) : seulement dans une matière que l'on enseigne à l'élève.
     */
    public function destroy($id)
    {
        $absence = $this->absenceAccessible($id);
        abort_unless($absence->matiere_id && $this->enseignant->enseigneA($absence->eleve_id, $absence->matiere_id), 403,
            "Seul le professeur de la matière ou l'administration peut supprimer cette absence.");

        $absence->delete();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Absence supprimée avec succès.']);
        }

        return redirect()->route('enseignant.absences.index')->with('success', 'Absence supprimée.');
    }

    /**
     * Justifie une absence
     */
    public function justify(Request $request, $id)
    {
        $request->validate([
            'motif' => 'required|string|max:255'
        ]);

        $absence = $this->absenceAccessible($id);

        try {
            $absence->update([
                'justifiee' => true, // ← CORRIGÉ: 'justifiee' au lieu de 'justifie'
                'motif' => $request->motif
            ]);

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Absence justifiée avec succès.'
                ]);
            }

            return redirect()->back()->with('success', 'Absence justifiée avec succès.');
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la justification.'
                ], 500);
            }

            return back()->with('error', 'Erreur lors de la justification.');
        }
    }

    /**
     * Marque une présence (supprime l'absence)
     */
    public function marquerPresence(Request $request, $eleveId)
    {
        $request->validate([
            'date_absence' => 'required|date',
            'heure_debut' => 'required',
        ]);
        abort_unless($this->enseignant->enseigneA((int) $eleveId), 403, "Cet élève n'est pas dans une classe que vous enseignez.");

        $absence = Absence::query()->where('eleve_id', $eleveId)
            ->where('date_absence', $request->date_absence)
            ->where('heure_debut', $request->heure_debut)
            ->first();

        if ($absence) {
            $absence->delete();
            return response()->json(['success' => true, 'message' => 'Présence marquée avec succès.']);
        }

        return response()->json(['success' => false, 'message' => 'Absence non trouvée.'], 404);
    }

    /**
     * Récupère les élèves d'une classe pour le formulaire (API)
     */
    public function getElevesByClasse($classeId)
    {
        abort_unless($this->enseignant->enseigneEn((int) $classeId), 403, "Cette classe ne vous est pas confiée.");

        try {
            $eleves = Eleve::query()->whereHas('inscriptions', function($q) use ($classeId) {
                $q->where('classe_id', $classeId)
                  ->whereIn('statut', ['inscrit', 'active', '1']);
            })->select('id', 'nom', 'prenom', 'matricule')->get();

            return response()->json([
                'success' => true,
                'data' => $eleves
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des élèves.'
            ], 500);
        }
    }

    /** L'absence, à condition que l'élève soit dans une classe de l'enseignant. */
    private function absenceAccessible($id): Absence
    {
        $absence = Absence::findOrFail($id);
        abort_unless($this->enseignant->enseigneA($absence->eleve_id), 403, "Vous n'avez pas accès à cette absence.");

        return $absence;
    }

    /** Les élèves inscrits (inscription active) dans mes classes. */
    private function mesEleves()
    {
        return Inscription::query()->actives()->whereIn('classe_id', $this->mesClasses()->select('id'))->distinct()->pluck('eleve_id');
    }

    private function mesClasses()
    {
        return Classe::query()->whereIn('id', EnseignantMatiereClasse::query()->where('enseignant_id', $this->enseignant->id)->select('classe_id'))->orderBy('nom');
    }

    private function mesMatieres()
    {
        return Matiere::query()->whereIn('id', EnseignantMatiereClasse::query()->where('enseignant_id', $this->enseignant->id)->select('matiere_id'))->orderBy('nom')->get();
    }

    /** La classe actuelle de chaque élève (inscription active) : eleve_id => nom de classe. */
    private function classesDesEleves($eleveIds)
    {
        return Inscription::query()->actives()->whereIn('eleve_id', $eleveIds)->with('classe:id,nom')->get()
            ->mapWithKeys(fn ($i) => [$i->eleve_id => $i->classe?->nom]);
    }

    /** Mes classes avec leurs élèves inscrits, et mes matières, pour le formulaire. */
    private function listes(): array
    {
        return [
            'classes' => $this->mesClasses()->with(['eleves' => fn ($q) => $q->wherePivotIn('statut', ['inscrit', 'active', '1'])->orderBy('nom')->orderBy('prenom')])->get(),
            'matieres' => $this->mesMatieres(),
        ];
    }

    private function getStatistiques($eleveIds): array
    {
        $r = Absence::query()->whereIn('eleve_id', $eleveIds)->toBase()
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN justifiee THEN 1 ELSE 0 END) as justifiees')
            ->selectRaw('SUM(CASE WHEN date_absence >= ? THEN 1 ELSE 0 END) as ce_mois', [today()->startOfMonth()->toDateString()])
            ->first();
        $total = (int) $r->total;
        $justifiees = (int) $r->justifiees;

        return [
            'total_absences' => $total,
            'justifiees' => $justifiees,
            'non_justifiees' => $total - $justifiees,
            'ce_mois' => (int) $r->ce_mois,
            'taux_justification' => $total ? round(100 * $justifiees / $total) : 0,
        ];
    }

    /**
     * Bilan des absences : par mois, par classe, élèves les plus absents.
     */
    public function statistiques()
    {
        $eleveIds = $this->mesEleves();
        $mois = \App\Support\Statistiques::douzeDerniersMois();
        $absences = Absence::query()->whereIn('eleve_id', $eleveIds)
            ->whereDate('date_absence', '>=', array_values($mois)[0])->get(['date_absence', 'justifiee']);

        $parMois = \App\Support\Statistiques::parMois($absences->map(fn ($a) => [$a->date_absence, 1]), $mois);

        $parClasse = $this->mesClasses()->get()->map(function ($classe) {
            $ids = Inscription::query()->actives()->where('classe_id', $classe->id)->select('eleve_id');
            $r = Absence::query()->whereIn('eleve_id', $ids)->toBase()
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN justifiee THEN 1 ELSE 0 END) as justifiees')->first();

            return [
                'classe' => $classe,
                'eleves' => Inscription::query()->actives()->where('classe_id', $classe->id)->count(),
                'total' => (int) $r->total,
                'justifiees' => (int) $r->justifiees,
            ];
        });

        $plusAbsents = Absence::query()->whereIn('eleve_id', $eleveIds)
            ->selectRaw('eleve_id, COUNT(*) as total, SUM(CASE WHEN justifiee THEN 0 ELSE 1 END) as non_justifiees')
            ->groupBy('eleve_id')->orderByDesc('total')->limit(8)->with('eleve')->get();

        return view('enseignant.absences-statistiques', [
            'statistiques' => $this->getStatistiques($eleveIds),
            'parMois' => $parMois,
            'parClasse' => $parClasse,
            'plusAbsents' => $plusAbsents,
            'classesEleves' => $this->classesDesEleves($plusAbsents->pluck('eleve_id')),
        ]);
    }

    /**
     * Calendrier du mois : les absences jour par jour.
     */
    public function calendrier(Request $request)
    {
        $request->validate(['mois' => 'nullable|integer|between:1,12', 'annee' => 'nullable|integer|between:2000,2100']);
        $debut = Carbon::create($request->integer('annee') ?: now()->year, $request->integer('mois') ?: now()->month, 1)->startOfDay();

        $absences = Absence::query()->whereIn('eleve_id', $this->mesEleves())
            ->whereBetween('date_absence', [$debut, $debut->copy()->endOfMonth()])
            ->with(['eleve', 'matiere'])->orderBy('heure_debut')->get()
            ->groupBy(fn ($a) => $a->date_absence->format('Y-m-d'));

        return view('enseignant.absences-calendrier', [
            'absences' => $absences,
            'debut' => $debut,
            'jour' => $request->query('jour'),
        ]);
    }
}
