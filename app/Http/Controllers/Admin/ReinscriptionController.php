<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;
use App\Services\ReinscriptionService;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\AnneeScolaire;
use App\Models\Reinscription;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ReinscriptionController extends Controller
{
    /**
     * Afficher la liste des réinscriptions
     */
    public function index(Request $request)
    {
        $query = Reinscription::with(['eleve', 'classe', 'anneeScolaire']);

        // Filtres
        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', $request->annee_scolaire_id);
        }

        if ($request->filled('classe_id')) {
            $query->where('classe_id', $request->classe_id);
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('eleve', function($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhere('matricule', 'like', "%{$search}%");
            });
        }

        // Tri
        $query->orderBy('created_at', 'desc');

        $reinscriptions = $query->paginate(\App\Support\Pagination::parPage())->withQueryString();

        // Données pour les filtres
        $anneesScolaires = AnneeScolaire::orderBy('nom', 'desc')->get();
        $classes = Classe::orderBy('nom')->get();
        $statuts = Reinscription::STATUTS;
        $parStatut = Reinscription::query()->selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut');

        return view('admin.reinscriptions.index', compact(
            'reinscriptions',
            'anneesScolaires',
            'classes',
            'statuts',
            'parStatut'
        ));
    }

    /**
     * Afficher le formulaire de création
     */
    public function create()
    {
        $anneesScolaires = AnneeScolaire::orderBy('date_debut', 'desc')->get();
        // Par défaut, l'année la plus récente : on réinscrit pour l'année qui vient.
        $reinscription = new Reinscription([
            'eleve_id' => request('eleve_id'),
            'annee_scolaire_id' => $anneesScolaires->first()?->id,
            'date_reinscription' => now(),
            'statut' => 'en_attente',
        ]);

        return view('admin.reinscriptions.formulaire', [
            'reinscription' => $reinscription,
            'eleves' => Eleve::orderBy('nom')->orderBy('prenom')->get(),
            'classes' => $this->classes(),
            'anneesScolaires' => $anneesScolaires,
            'statuts' => Reinscription::STATUTS,
        ]);
    }

    /**
     * Enregistrer une nouvelle réinscription
     */
    public function store(Request $request, ReinscriptionService $service)
    {
        $validated = $request->validate([
            'eleve_id' => 'required|exists:eleves,id',
            'classe_id' => 'required|exists:classes,id',
            'annee_scolaire_id' => 'required|exists:annee_scolaires,id',
            'date_reinscription' => 'required|date',
            'statut' => 'required|in:en_attente,confirmee,annulee',
            'observation' => 'nullable|string|max:1000',
        ]);

        // Vérifier si l'élève a déjà une réinscription pour cette année
        $existing = Reinscription::where('eleve_id', $validated['eleve_id'])
            ->where('annee_scolaire_id', $validated['annee_scolaire_id'])
            ->first();

        if ($existing) {
            return back()
                ->withInput()
                ->withErrors(['eleve_id' => 'Cet élève a déjà une réinscription pour cette année scolaire.']);
        }

        $inscrit = DB::transaction(fn () => $service->appliquer(Reinscription::create($validated)));

        return redirect()
            ->route('admin.reinscriptions.index')
            ->with('success', 'Réinscription créée avec succès.' . $this->suite($validated['statut'], $inscrit));
    }

    /**
     * Afficher les détails d'une réinscription
     */
    public function show(Reinscription $reinscription)
    {
        $reinscription->load(['eleve', 'classe', 'anneeScolaire']);
        $decision = $reinscription->decisionPrecedente();

        return view('admin.reinscriptions.show', compact('reinscription', 'decision'));
    }

    /**
     * Afficher le formulaire d'édition
     */
    public function edit(Reinscription $reinscription)
    {
        return view('admin.reinscriptions.formulaire', [
            'reinscription' => $reinscription->load(['eleve', 'anneeScolaire']),
            'eleves' => collect(),
            'classes' => $this->classes(),
            'anneesScolaires' => AnneeScolaire::orderBy('date_debut', 'desc')->get(),
            'statuts' => Reinscription::STATUTS,
        ]);
    }

    /** Les classes, chacune avec son année, pour filtrer la liste dans le formulaire. */
    private function classes()
    {
        return Classe::orderBy('nom')->get()->map(fn ($c) => ['id' => $c->id, 'nom' => $c->nom, 'annee' => $c->annee_scolaire_id]);
    }

    /**
     * Mettre à jour une réinscription
     */
    public function update(Request $request, Reinscription $reinscription, ReinscriptionService $service)
    {
        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'date_reinscription' => 'required|date',
            'statut' => 'required|in:en_attente,confirmee,annulee',
            'observation' => 'nullable|string|max:1000',
        ]);

        $etaitConfirmee = $reinscription->statut === 'confirmee';
        $ancienneClasseId = $etaitConfirmee ? $reinscription->classe_id : null;

        $inscrit = DB::transaction(function () use ($reinscription, $validated, $service, $ancienneClasseId) {
            $reinscription->update($validated);

            return $service->appliquer($reinscription->refresh(), $ancienneClasseId);
        });

        if ($etaitConfirmee && $validated['statut'] !== 'confirmee') {
            session()->flash('warning', 'L\'inscription de l\'élève n\'a pas été modifiée. S\'il ne revient pas, désactivez-la dans la liste des inscriptions.');
        }

        return redirect()
            ->route('admin.reinscriptions.show', $reinscription)
            ->with('success', 'Réinscription mise à jour avec succès.' . $this->suite($validated['statut'], $inscrit));
    }

    /**
     * Supprimer une réinscription
     */
    public function destroy(Reinscription $reinscription)
    {
        $reinscription->delete();

        return redirect()
            ->route('admin.reinscriptions.index')
            ->with('success', 'Réinscription supprimée avec succès.');
    }

    private function suite(string $statut, bool $inscrit): string
    {
        if ($statut !== 'confirmee') {
            return '';
        }

        return $inscrit
            ? ' L\'élève est inscrit dans sa classe.'
            : ' L\'élève rejoindra sa classe à l\'activation de cette année scolaire.';
    }
}
