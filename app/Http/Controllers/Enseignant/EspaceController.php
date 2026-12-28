<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;

use App\Services\CalculBulletinService;
use App\Models\EmploiDuTemps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Enseignant;
use App\Models\EnseignantMatiereClasse;
use App\Models\Evaluation;
use App\Models\Absence;
use App\Models\Note;
use App\Models\Inscription;
use App\Models\AnneeScolaire;
use App\Services\AppelService;
use App\Support\Statistiques;

class EspaceController extends Controller
{
    /**
     * Middleware pour s'assurer que l'utilisateur est connecté et est un enseignant
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Récupère l'enseignant connecté
     */
    private function getEnseignantConnecte()
    {
        $user = Auth::user();
        
        if (!$user) {
            return null;
        }

        return Enseignant::query()->where('user_id', $user->id)->first();
    }

    /**
     * Affiche le tableau de bord de l'enseignant
     */
    public function dashboard()
    {
        $enseignant = $this->getEnseignantConnecte();

        if (!$enseignant) {
            return redirect('/')
                ->with('error', 'Aucun profil enseignant associé à votre compte. Veuillez contacter l\'administrateur.');
        }

        $annee = AnneeScolaire::query()->where('active', true)->first();

        $emploiDuTemps = EmploiDuTemps::query()->where('enseignant_id', $enseignant->id)
            ->whereHas('anneeScolaire', fn ($q) => $q->where('active', true))
            ->with(['classe', 'matiere'])
            ->orderBy('jour')
            ->orderBy('heure_debut')
            ->get();

        $affectations = EnseignantMatiereClasse::query()->where('enseignant_id', $enseignant->id)
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))->get();

        // Ses classes : celles où il est affecté et celles de son emploi du temps
        $classeIds = $affectations->pluck('classe_id')->merge($emploiDuTemps->pluck('classe_id'))->filter()->unique()->values();

        $eleveIds = Inscription::query()->whereIn('classe_id', $classeIds)->actives()->pluck('eleve_id');

        $mesEvaluations = Evaluation::query()->where('enseignant_id', $enseignant->id);

        // Cours du jour, avec l'appel fait ou non et le lien pour le faire
        $coursDuJour = collect();
        if ($annee && $annee->enCours()) {
            $coursDuJour = app(AppelService::class)->etats(today(), $annee)['cours']
                ->filter(fn ($l) => $l['cours']->enseignant_id === $enseignant->id)
                ->map(function ($l) use ($affectations) {
                    $affectation = $affectations->first(fn ($a) => $a->classe_id === $l['cours']->classe_id && $a->matiere_id === $l['cours']->matiere_id);

                    return $l + ['lien' => $affectation ? route('enseignant.appel.create', ['affectation' => $affectation->id, 'debut' => $l['debut'], 'fin' => $l['fin']]) : null];
                })->values();
        }

        // Ses évaluations de l'année, pour les graphiques
        $evaluationsAnnee = (clone $mesEvaluations)->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->with('classe:id,nom')->orderBy('date_evaluation')->get(['id', 'nom', 'classe_id', 'date_evaluation']);
        $notesParEvaluation = Statistiques::notesParEvaluation($evaluationsAnnee->pluck('id'));
        $evolution = $evaluationsAnnee->filter(fn ($e) => isset($notesParEvaluation[$e->id]) && $notesParEvaluation[$e->id]->nombre > 0)
            ->take(-8)->values()
            ->map(fn ($e) => [
                'libelle' => $e->date_evaluation->format('d/m'),
                'info' => $e->nom . ' (' . $e->classe?->nom . ')',
                'moyenne' => round($notesParEvaluation[$e->id]->somme / $notesParEvaluation[$e->id]->nombre, 2),
            ]);

        return view('enseignant.dashboard', [
            'enseignant' => $enseignant,
            'classesCount' => $classeIds->count(),
            'elevesCount' => $eleveIds->unique()->count(),
            'evaluationsAVenir' => (clone $mesEvaluations)->upcoming()->with(['classe:id,nom', 'matiere:id,nom'])->orderBy('date_evaluation')->limit(5)->get(),
            'evaluationsAVenirCount' => (clone $mesEvaluations)->upcoming()->count(),
            // Évaluations déjà passées où aucune note n'a encore été saisie
            'notesASaisir' => (clone $mesEvaluations)->whereDate('date_evaluation', '<', today())->doesntHave('notes')
                ->with(['classe:id,nom', 'matiere:id,nom'])->orderByDesc('date_evaluation')->limit(5)->get(),
            'notesASaisirCount' => (clone $mesEvaluations)->whereDate('date_evaluation', '<', today())->doesntHave('notes')->count(),
            'absencesCount' => Absence::query()->whereIn('eleve_id', $eleveIds)->whereDate('date_absence', today())->count(),
            'dernieresNotes' => Note::query()
                ->whereHas('evaluation', fn ($q) => $q->where('enseignant_id', $enseignant->id))
                ->with(['eleve', 'evaluation.matiere'])
                ->latest('updated_at')->limit(5)->get(),
            'emploiDuTemps' => $emploiDuTemps,
            'coursDuJour' => $coursDuJour,
            'anneeEnCours' => (bool) $annee?->enCours(),
            'evolution' => $evolution,
            'moyennesClasses' => Statistiques::moyennesParClasse($evaluationsAnnee),
            'repartition' => Statistiques::repartitionNotes(Note::query()->whereIn('evaluation_id', $evaluationsAnnee->pluck('id'))),
        ]);
    }

    /**
     * Affiche les classes de l'enseignant
     */
    public function mesClasses()
    {
        $enseignant = $this->getEnseignantConnecte();

        if (!$enseignant) {
            return redirect('/')
                ->with('error', 'Aucun profil enseignant associé à votre compte.');
        }

        // Une carte par classe, avec les matières que j'y enseigne et quelques repères
        $classes = EnseignantMatiereClasse::query()->where('enseignant_id', $enseignant->id)
            ->with(['classe', 'matiere', 'anneeScolaire'])->get()
            ->filter(fn ($a) => $a->classe)
            ->groupBy('classe_id')
            ->map(function ($affectations) use ($enseignant) {
                $classe = $affectations->first()->classe;
                $eleves = Inscription::query()->actives()->where('classe_id', $classe->id)->select('eleve_id');
                $evaluations = Evaluation::query()->where('enseignant_id', $enseignant->id)->where('classe_id', $classe->id)
                    ->whereHas('anneeScolaire', fn ($q) => $q->where('active', true));

                return [
                    'classe' => $classe,
                    'affectations' => $affectations->sortBy(fn ($a) => $a->matiere?->nom)->values(),
                    'eleves' => Inscription::query()->actives()->where('classe_id', $classe->id)->count(),
                    'evaluations' => (clone $evaluations)->count(),
                    'moyenne' => Note::statistiquesSur20(Note::query()->whereIn('evaluation_id', (clone $evaluations)->select('id')))['moyenne_generale'] ?: null,
                    'non_justifiees' => Absence::query()->whereIn('eleve_id', $eleves)->where('justifiee', false)
                        ->whereIn('matiere_id', $affectations->pluck('matiere_id'))->count(),
                ];
            })
            ->sortBy(fn ($c) => $c['classe']->nom)->values();

        return view('enseignant.classes', compact('classes', 'enseignant'));
    }

    /**
     * Affiche le profil de l'enseignant
     */
    public function profil()
    {
        $enseignant = $this->getEnseignantConnecte();

        if (!$enseignant) {
            return redirect('/')
                ->with('error', 'Aucun profil enseignant associé à votre compte.');
        }

        return view('enseignant.profil', compact('enseignant'));
    }

    /**
     * Affiche l'emploi du temps de l'enseignant pour l'année en cours
     */
    public function emploiDuTemps()
    {
        $enseignant = $this->getEnseignantConnecte();

        if (!$enseignant) {
            return redirect('/')
                ->with('error', 'Aucun profil enseignant associé à votre compte.');
        }

        $emplois = EmploiDuTemps::query()->where('enseignant_id', $enseignant->id)
            ->whereHas('anneeScolaire', fn ($q) => $q->where('active', true))
            ->with(['classe', 'matiere'])
            ->orderBy('jour')
            ->orderBy('heure_debut')
            ->get();

        return view('enseignant.emploi-du-temps', compact('emplois', 'enseignant'));
    }

    /**
     * Statistiques des notes de l'enseignant, par classe et matière, pour l'année en cours
     */
    public function statistiques(Request $request, CalculBulletinService $calcul)
    {
        $enseignant = $this->getEnseignantConnecte();

        if (!$enseignant) {
            return redirect('/')
                ->with('error', 'Aucun profil enseignant associé à votre compte.');
        }

        $periodes = \App\Models\Etablissement::courant()->periodes();
        $periode = in_array($request->get('periode'), $periodes, true) ? $request->get('periode') : null;

        $evaluations = Evaluation::query()->where('enseignant_id', $enseignant->id)
            ->whereHas('anneeScolaire', fn ($q) => $q->where('active', true))
            ->when($periode, fn ($q) => $q->where('periode', $periode))
            ->with(['classe', 'matiere', 'notes.evaluation'])
            ->get();

        $lignes = $evaluations
            ->groupBy(fn (Evaluation $e) => $e->classe_id . '-' . $e->matiere_id)
            ->map(fn ($groupe) => [
                'classe' => $groupe->first()->classe?->nom ?? 'N/A',
                'matiere' => $groupe->first()->matiere?->nom ?? 'N/A',
                'evaluations' => $groupe->count(),
            ] + $this->resumeNotes($groupe->flatMap->notes, $calcul))
            ->sortBy(fn ($ligne) => [$ligne['classe'], $ligne['matiere']])
            ->values();

        $total = ['evaluations' => $evaluations->count()] + $this->resumeNotes($evaluations->flatMap->notes, $calcul);

        return view('enseignant.statistiques', compact('enseignant', 'lignes', 'total', 'periodes', 'periode'));
    }

    /** Résumé sur 20 d'un ensemble de notes */
    private function resumeNotes($notes, CalculBulletinService $calcul): array
    {
        $valeurs = $notes->map(fn (Note $note) => $note->note_sur_20);

        return [
            'notes' => $notes->count(),
            'moyenne' => $notes->isEmpty() ? null : round($calcul->moyenneMatiere($notes), 2),
            'min' => $valeurs->min(),
            'max' => $valeurs->max(),
            'reussite' => $notes->isEmpty() ? null : round($valeurs->filter(fn ($v) => $v >= \App\Models\Etablissement::courant()->seuil_sur20)->count() * 100 / $notes->count()),
        ];
    }
}
