<?php

namespace App\Http\Controllers;

use App\Models\Cours;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Services\CoursService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lecture des cours par les familles, contrôle par l'administration et envoi des fichiers.
 */
class CoursController extends Controller
{
    public function eleve(Request $request): View
    {
        return $this->page($request, $this->monDossier($request));
    }

    public function enfant(Request $request, Eleve $eleve): View
    {
        return $this->page($request, $eleve);
    }

    public function apiEleve(Request $request): JsonResponse
    {
        return $this->json($request, $this->monDossier($request));
    }

    public function apiEnfant(Request $request, int $eleve_id): JsonResponse
    {
        return $this->json($request, Eleve::findOrFail($eleve_id));
    }

    /** Seul point de sortie des fichiers : chaque rôle n'obtient que ce qu'il a le droit de lire. */
    public function fichier(Request $request, int $cours, CoursService $service)
    {
        $user = $request->user();

        $trouve = match (true) {
            $user->isAdmin() => Cours::query()->find($cours),
            $user->isEnseignant() => Cours::query()->where('enseignant_id', $user->enseignant?->id)->find($cours),
            $user->isEleve() => $user->eleve ? Cours::query()->pourEleve($user->eleve)->find($cours) : null,
            $user->isParent() => $user->parentEleve?->eleves->map(fn (Eleve $e) => Cours::query()->pourEleve($e)->find($cours))->filter()->first(),
            default => null,
        };

        return $service->servir($trouve ?? abort(404), $user, $request->boolean('telecharger'));
    }

    public function admin(Request $request): View
    {
        $cours = Cours::query()->filtrer($request->only('matiere', 'classe', 'periode', 'q'))
            ->when($request->query('etat') === 'masque', fn ($q) => $q->whereNotNull('cours.masque_le'))
            ->with(['matiere', 'chapitre', 'classes', 'enseignant', 'anneeScolaire'])->withCount('consultations')->latest('cours.id')->paginate(30)->withQueryString();

        return view('admin.cours.index', [
            'cours' => $cours,
            'matieres' => \App\Models\Matiere::query()->orderBy('nom')->get(['id', 'nom']),
            'classes' => \App\Models\Classe::query()->whereHas('anneeScolaire', fn ($q) => $q->where('active', true))->orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    public function masquer(Request $request, Cours $cours): RedirectResponse
    {
        if ($cours->masque_le) {
            $cours->update(['masque_le' => null, 'masque_par' => null, 'masque_motif' => null]);

            return back()->with('success', "Le cours « $cours->titre » est de nouveau visible.");
        }

        $donnees = $request->validate(['motif' => ['required', 'string', 'min:5', 'max:255']], ['motif.*' => 'Expliquez à l\'enseignant pourquoi ce cours est masqué.']);
        $cours->update(['masque_le' => now(), 'masque_par' => $request->user()->name, 'masque_motif' => $donnees['motif']]);

        if ($compte = $cours->enseignant?->user) {
            app(\App\Services\NotificationService::class)->envoyer($compte, ['type' => 'warning', 'title' => 'Cours masqué par l\'administration', 'message' => "$cours->titre : {$donnees['motif']}", 'link' => route('enseignant.cours.show', $cours)]);
        }

        return back()->with('success', "Le cours « $cours->titre » n'est plus visible des élèves. L'enseignant est prévenu.");
    }

    public function reglages(Request $request): RedirectResponse
    {
        Etablissement::findOrFail($request->user()->etablissement_id)->update(['cours_notifier_parents' => $request->boolean('cours_notifier_parents')]);

        return back()->with('success', 'Réglage enregistré.');
    }

    private function monDossier(Request $request): Eleve
    {
        return $request->user()->eleve ?? abort(404);
    }

    private function page(Request $request, Eleve $eleve): View
    {
        $tous = Cours::query()->pourEleve($eleve)->with(['matiere', 'chapitre'])->get();

        return view('famille.cours', [
            'eleve' => $eleve,
            'matieres' => $tous->pluck('matiere')->unique('id')->sortBy('nom'),
            'chapitres' => $tous->when($request->integer('matiere'), fn ($c, $m) => $c->where('matiere_id', $m))->pluck('chapitre')->filter()->unique('id')->sortBy('ordre'),
            'cours' => $this->requete($request, $eleve)->get()->groupBy(fn (Cours $c) => $c->matiere->nom),
            'total' => $tous->count(),
        ]);
    }

    private function json(Request $request, Eleve $eleve): JsonResponse
    {
        return response()->json(['cours' => $this->requete($request, $eleve)->get()->map(fn (Cours $c) => [
            'id' => $c->id, 'titre' => $c->titre, 'description' => $c->description, 'periode' => $c->periode,
            'matiere' => ['id' => $c->matiere->id, 'nom' => $c->matiere->nom], 'chapitre' => $c->chapitre ? ['id' => $c->chapitre->id, 'titre' => $c->chapitre->titre] : null,
            'enseignant' => trim("{$c->enseignant->prenom} {$c->enseignant->nom}"), 'publie_le' => $c->publie_le->toIso8601String(),
            'fichier_nom' => $c->nom_telechargement, 'taille' => $c->fichier_taille,
        ])->values()]);
    }

    private function requete(Request $request, Eleve $eleve)
    {
        return Cours::query()->pourEleve($eleve)->filtrer($request->only('matiere', 'chapitre', 'periode', 'q'))->ranges()->with(['matiere', 'chapitre', 'enseignant']);
    }
}
