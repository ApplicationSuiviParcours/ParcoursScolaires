<?php

namespace App\Http\Controllers\Api\Parent;

use App\Services\CalculBulletinService;
use App\Http\Controllers\Controller;
use App\Http\Resources\EleveResource;
use App\Http\Resources\NoteResource;
use App\Http\Resources\AbsenceResource;
use App\Models\Note;
use App\Models\Absence;
use App\Models\Bulletin;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Get parent dashboard data (children stats, recent notes/absences/bulletins).
     */
    public function index(): AnonymousResourceCollection
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        if (!$user || !$user->isParent()) {
            abort(403, 'Accès non autorisé.');
        }

        $parent = $user->parentEleve;
        if (!$parent) {
            return EleveResource::collection(collect([]));
        }

        $enfants = $parent->eleves()
            ->with(['inscriptionActive.classe.anneeScolaire'])
            ->get();

        $calcul = app(CalculBulletinService::class);

        $enfants->transform(function ($enfant) use ($calcul) {
            $allNotes = Note::query()->where('eleve_id', $enfant->id)
                ->with(['evaluation.matiere'])
                ->get();

            $notesAnnee = $calcul->anneeActive($allNotes);
            $moyennesParMatiere = $calcul->moyennesParMatiere($notesAnnee)->values();

            $absences = Absence::query()->where('eleve_id', $enfant->id)
                ->with(['matiere'])
                ->latest('date_absence')
                ->limit(5)
                ->get();

            // Le plus récent : par date du bulletin (plusieurs peuvent être créés au même instant).
            $bulletinCourant = Bulletin::query()->where('eleve_id', $enfant->id)
                ->orderByDesc('date_bulletin')->orderByDesc('id')
                ->first();

            $classeId = $enfant->inscriptionActive?->classe_id ?? $enfant->classe_id;
            $moyenneClasse = ($classeId ? $calcul->moyenneClasse($classeId) : null) ?? 'N/A';

            $enfant->stats = [
                'moyenne_classe' => $moyenneClasse,
                'moyenne_generale' => $calcul->moyenneGenerale($notesAnnee) ?? 0,
                'total_notes' => $allNotes->count(),
                'total_absences' => $enfant->absences()->count(),
                'total_bulletins' => $enfant->bulletins()->count(),
                'absences_non_justifiees' => $enfant->absences()->where('justifiee', false)->count(),
                'moyennes_par_matiere' => $moyennesParMatiere,
                'dernieres_notes' => NoteResource::collection($allNotes->sortByDesc(fn ($n) => [$n->evaluation?->date_evaluation?->format('Y-m-d'), $n->id])->take(5)->values()),
                'dernieres_absences' => AbsenceResource::collection($absences),
                'dernier_bulletin' => $bulletinCourant ? [
                    'periode' => $bulletinCourant->periode,
                    'moyenne' => $bulletinCourant->moyenne_generale,
                    'rang' => $bulletinCourant->rang,
                ] : null,
            ];

            return $enfant;
        });

        // Global stats for parent
        $statsGlobal = [
            'total_enfants' => $enfants->count(),
            'total_notes' => Note::query()->whereHas('eleve.parents', fn($q) => $q->where('parent_eleve_id', $parent->id))->count(),
            'total_absences' => Absence::query()->whereHas('eleve.parents', fn($q) => $q->where('parent_eleve_id', $parent->id))->count(),
        ];

        return EleveResource::collection($enfants)->additional(['stats_global' => $statsGlobal]);
    }
}