<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use App\Http\Requests\EnregistrerCoursRequest;
use App\Models\AnneeScolaire;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\CoursConsultation;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Services\CoursService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** L'enseignant gère ses propres supports de cours. */
class CoursController extends Controller
{
    public function __construct(private CoursService $service)
    {
    }

    public function index(Request $request): View
    {
        $enseignant = $this->enseignant($request);
        $annees = AnneeScolaire::query()->where(fn ($q) => $q->where('active', true)
            ->orWhereIn('id', Cours::query()->where('enseignant_id', $enseignant->id)->select('annee_scolaire_id')))->orderByDesc('date_debut')->get();
        $annee = $annees->firstWhere('id', $request->integer('annee')) ?? $annees->firstWhere('active', true) ?? $annees->first();

        return view('enseignant.cours.index', [
            'annees' => $annees,
            'annee' => $annee,
            'affectations' => $annee ? $this->service->affectations($enseignant, $annee->id) : collect(),
            'chapitres' => Chapitre::query()->where('enseignant_id', $enseignant->id)->where('annee_scolaire_id', $annee?->id)->with('matiere')->orderBy('matiere_id')->orderBy('ordre')->get(),
            'cours' => $this->liste($request, $enseignant)->where('cours.annee_scolaire_id', $annee?->id)->paginate(\App\Support\Pagination::parPage())->withQueryString(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        return $this->formulaire($request, new Cours());
    }

    public function store(EnregistrerCoursRequest $request): RedirectResponse
    {
        $cours = $this->service->enregistrer(new Cours(), $this->enseignant($request), $this->anneeActive(), $request->validated(), $request->file('fichier'));

        return redirect()->route('enseignant.cours.show', $cours)->with('success', $this->message($cours));
    }

    public function show(Request $request, Cours $cours): View
    {
        $this->verifier($request, $cours);
        $cours->load(['matiere', 'chapitre', 'classes', 'anneeScolaire']);
        $active = AnneeScolaire::query()->where('active', true)->first();

        $consultations = CoursConsultation::query()->where('cours_id', $cours->id)->get()->groupBy('user_id');
        $eleves = Inscription::query()->actives()->where('annee_scolaire_id', $cours->annee_scolaire_id)->whereIn('classe_id', $cours->classes->pluck('id'))
            ->with(['eleve', 'classe'])->get()->filter(fn ($i) => $i->eleve)
            ->map(fn ($i) => ['eleve' => $i->eleve, 'classe' => $i->classe?->nom, 'consultations' => $consultations->get($i->eleve->user_id, collect())])
            ->sortBy(fn ($l) => [$l['consultations']->isEmpty(), $l['eleve']->nom, $l['eleve']->prenom])->values();

        return view('enseignant.cours.show', [
            'cours' => $cours,
            'eleves' => $eleves,
            'vues' => $consultations->flatten()->where('type', 'vue')->count(),
            'telechargements' => $consultations->flatten()->where('type', 'telechargement')->count(),
            'copiePour' => $active ? $this->service->affectations($this->enseignant($request), $active->id)->where('matiere_id', $cours->matiere_id)
                ->reject(fn ($a) => $cours->annee_scolaire_id === $active->id && $cours->classes->contains('id', $a->classe_id))->unique('classe_id') : collect(),
        ]);
    }

    public function edit(Request $request, Cours $cours): View|RedirectResponse
    {
        $this->verifier($request, $cours, true);

        return $this->formulaire($request, $cours->load(['classes', 'chapitre']));
    }

    public function update(EnregistrerCoursRequest $request, Cours $cours): RedirectResponse
    {
        $this->verifier($request, $cours, true);
        $this->service->enregistrer($cours, $this->enseignant($request), $cours->anneeScolaire, $request->validated(), $request->file('fichier'));

        return redirect()->route('enseignant.cours.show', $cours)->with('success', $this->message($cours));
    }

    public function destroy(Request $request, Cours $cours): RedirectResponse
    {
        $this->verifier($request, $cours, true);
        $this->service->supprimer($cours);

        return redirect()->route('enseignant.cours.index')->with('success', "Cours « $cours->titre » supprimé.");
    }

    public function dupliquer(Request $request, Cours $cours): RedirectResponse
    {
        $this->verifier($request, $cours);
        $donnees = $request->validate(['classes' => ['required', 'array'], 'classes.*' => ['integer', 'exists:classes,id']], ['classes.required' => 'Choisissez au moins une classe.']);
        $copie = $this->service->dupliquer($cours, $this->anneeActive(), $donnees['classes']);

        return redirect()->route('enseignant.cours.edit', $copie)->with('success', 'Copie créée en brouillon. Vérifiez-la puis publiez-la.');
    }

    public function chapitres(Request $request): RedirectResponse
    {
        $enseignant = $this->enseignant($request);
        $donnees = $request->validate([
            'chapitres' => ['required', 'array', 'max:300'],
            'chapitres.*.titre' => ['required', 'string', 'max:150'],
            'chapitres.*.ordre' => ['required', 'integer', 'min:1', 'max:999'],
        ], ['chapitres.*' => 'Chaque chapitre doit avoir un titre et un numéro d\'ordre.']);

        foreach (Chapitre::query()->where('enseignant_id', $enseignant->id)->whereKey(array_keys($donnees['chapitres']))->get() as $chapitre) {
            $saisie = $donnees['chapitres'][$chapitre->id];
            $double = Chapitre::query()->where($chapitre->only('enseignant_id', 'matiere_id', 'annee_scolaire_id'))->where('titre', $saisie['titre'])->whereKeyNot($chapitre->id)->exists();

            if ($double) {
                return back()->with('error', "Deux chapitres ne peuvent pas porter le même titre : « {$saisie['titre']} ».");
            }

            $chapitre->update($saisie);
        }

        return back()->with('success', 'Chapitres enregistrés.');
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $enseignant = $this->enseignant($request);
        $annee = $this->anneeActive();

        return response()->json([
            'affectations' => $this->service->affectations($enseignant, $annee->id)->groupBy('matiere_id')->map(fn ($g) => [
                'matiere' => ['id' => $g[0]->matiere->id, 'nom' => $g[0]->matiere->nom],
                'classes' => $g->unique('classe_id')->map(fn ($a) => ['id' => $a->classe->id, 'nom' => $a->classe->nom])->values(),
            ])->values(),
            'taille_max' => CoursService::tailleMax(),
            'cours' => $this->liste($request, $enseignant)->where('cours.annee_scolaire_id', $annee->id)->get()->map(fn (Cours $c) => $this->resume($c))->values(),
        ]);
    }

    public function apiStore(EnregistrerCoursRequest $request): JsonResponse
    {
        $cours = $this->service->enregistrer(new Cours(), $this->enseignant($request), $this->anneeActive(), $request->validated(), $request->file('fichier'));

        return response()->json(['message' => $this->message($cours), 'cours' => $this->resume($cours->load(['matiere', 'chapitre', 'classes']))], 201);
    }

    private function resume(Cours $c): array
    {
        return [
            'id' => $c->id, 'titre' => $c->titre, 'matiere' => $c->matiere->nom, 'chapitre' => $c->chapitre?->titre, 'periode' => $c->periode,
            'classes' => $c->classes->pluck('nom'), 'etat' => $c->etat, 'etat_libelle' => Cours::ETATS[$c->etat], 'publie_le' => $c->publie_le?->toIso8601String(),
            'taille' => $c->fichier_taille, 'lecteurs' => (int) ($c->lecteurs ?? 0),
        ];
    }

    private function liste(Request $request, Enseignant $enseignant)
    {
        return Cours::query()->where('cours.enseignant_id', $enseignant->id)->filtrer($request->only('matiere', 'classe', 'periode', 'q'))->ranges()
            ->with(['matiere', 'chapitre', 'classes'])
            ->selectSub(CoursConsultation::query()->withoutGlobalScopes()->selectRaw('COUNT(DISTINCT user_id)')->whereColumn('cours_id', 'cours.id'), 'lecteurs');
    }

    private function formulaire(Request $request, Cours $cours): View|RedirectResponse
    {
        $enseignant = $this->enseignant($request);
        $annee = $cours->exists ? $cours->anneeScolaire : $this->anneeActive();
        $affectations = $this->service->affectations($enseignant, $annee->id);

        if ($affectations->isEmpty()) {
            return redirect()->route('enseignant.cours.index')->with('error', 'Aucune classe ne vous est affectée cette année. Demandez à l\'administration de vous affecter vos matières et vos classes.');
        }

        return view('enseignant.cours.formulaire', [
            'cours' => $cours, 'annee' => $annee,
            'matieres' => $affectations->groupBy('matiere_id')->map(fn ($g) => [
                'id' => $g[0]->matiere->id, 'nom' => $g[0]->matiere->nom,
                'classes' => $g->unique('classe_id')->map(fn ($a) => ['id' => $a->classe->id, 'nom' => $a->classe->nom])->sortBy('nom')->values(),
                'chapitres' => Chapitre::query()->where('enseignant_id', $enseignant->id)->where('annee_scolaire_id', $annee->id)->where('matiere_id', $g[0]->matiere_id)->orderBy('ordre')->pluck('titre'),
            ])->values(),
        ]);
    }

    private function message(Cours $cours): string
    {
        return match ($cours->etat) {
            'publie' => 'Cours publié. Les élèves concernés sont prévenus.',
            'programme' => 'Cours enregistré. Il sera publié le ' . $cours->publie_le->format('d/m/Y à H:i') . '.',
            'masque' => 'Cours enregistré. Il reste masqué par l\'administration.',
            default => 'Brouillon enregistré. Les élèves ne le voient pas.',
        };
    }

    private function enseignant(Request $request): Enseignant
    {
        return $request->user()->enseignant ?? abort(403, 'Aucun enseignant associé à ce compte.');
    }

    private function anneeActive(): AnneeScolaire
    {
        return AnneeScolaire::query()->where('active', true)->first() ?? abort(409, 'Aucune année scolaire n\'est active dans votre établissement.');
    }

    private function verifier(Request $request, Cours $cours, bool $ecriture = false): void
    {
        abort_unless((int) $cours->enseignant_id === (int) $this->enseignant($request)->id, 404);
        abort_if($ecriture && !$cours->estModifiable(), 403, 'Les cours des années passées ne se modifient plus. Vous pouvez les dupliquer.');
    }
}
