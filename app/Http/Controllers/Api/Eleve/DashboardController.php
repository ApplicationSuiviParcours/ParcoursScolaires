<?php

namespace App\Http\Controllers\Api\Eleve;

use App\Services\CalculBulletinService;
use App\Http\Controllers\Controller;
use App\Http\Resources\NoteResource;
use App\Http\Resources\AbsenceResource;
use App\Http\Resources\BulletinResource;
use App\Http\Resources\ClasseResource;
use App\Http\Resources\AnneeScolaireResource;
use App\Http\Resources\EleveResource;
use App\Models\Note;
use App\Models\Absence;
use App\Models\Bulletin;
use App\Models\Eleve;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Get eleve dashboard: own stats, recent notes/absences/bulletins/classe.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isEleve()) abort(403);

        $eleve = $user->eleve;
        if (!$eleve) abort(404, 'Elève non trouvé.');

        $eleve->load(['inscriptionActive.classe.anneeScolaire', 'classe']);
        $classe = $eleve->inscriptionActive?->classe ?? $eleve->classe;
        $annee = $eleve->inscriptionActive?->anneeScolaire ?? ($classe?->anneeScolaire);

        // Recent data
        $absences = Absence::query()->where('eleve_id', $eleve->id)
            ->with(['matiere'])
            ->latest('date_absence')
            ->limit(10)
            ->get();

        // Les plus récents d'abord, par date du bulletin (plusieurs peuvent être créés au même instant).
        $bulletins = Bulletin::query()->where('eleve_id', $eleve->id)
            ->with(['classe', 'anneeScolaire'])
            ->orderByDesc('date_bulletin')->orderByDesc('id')
            ->limit(3)
            ->get();

        $bulletinCourant = $bulletins->first();

        // Calculer les moyennes par matière (comme sur le web)
        $allNotes = Note::query()->where('eleve_id', $eleve->id)
            ->with('evaluation.matiere')
            ->get();

        // Dernières notes : par date de l'évaluation, pas par date de saisie.
        $notes = $allNotes->sortByDesc(fn ($n) => [$n->evaluation?->date_evaluation?->format('Y-m-d'), $n->id])->take(10)->values();

        $calcul = app(CalculBulletinService::class);
        $notesAnnee = $calcul->anneeActive($allNotes);
        $moyennesParMatiere = $calcul->moyennesParMatiere($notesAnnee)->values();
        $moyenneClasse = ($classe ? $calcul->moyenneClasse($classe->id) : null) ?? 'N/A';

        return response()->json([
            'eleve' => new EleveResource($eleve),
            'classe' => $classe ? new ClasseResource($classe) : null,
            'annee' => $annee ? new AnneeScolaireResource($annee) : null,
            'stats' => [
                'moyenne_classe' => $moyenneClasse,
                'moyenne_generale' => $calcul->moyenneGenerale($notesAnnee) ?? 0,
                'total_notes' => $allNotes->count(),
                'total_absences' => $eleve->absences()->count(),
                'absences_non_justifiees' => $eleve->absences()->where('justifiee', false)->count(),
                'nb_bulletins' => $eleve->bulletins()->count(),
                'moyennes_par_matiere' => $moyennesParMatiere,
            ],
            'bulletin_recent' => $bulletinCourant ? [
                'id' => $bulletinCourant->id,
                'periode' => $bulletinCourant->periode,
                'moyenne' => $bulletinCourant->moyenne_generale,
                'rang' => $bulletinCourant->rang,
                'appreciation' => $bulletinCourant->appreciation,
            ] : null,
            'recent' => [
                'notes' => NoteResource::collection($notes),
                'absences' => AbsenceResource::collection($absences),
                'bulletins' => BulletinResource::collection($bulletins),
            ],
        ]);
    }

    /**
     * Parcours scolaire complet de l'élève connecté.
     */
    public function parcours(Request $request, \App\Services\ParcoursService $parcours): JsonResponse
    {
        $eleve = $this->eleveConnecte();

        return response()->json($parcours->json($eleve, url('/api/eleve/parcours/livret'), fn ($annee) => url("/api/eleve/parcours/$annee/certificat")));
    }

    /** Livret de parcours (PDF) pour l'application mobile. */
    public function livret(\App\Services\ParcoursService $parcours)
    {
        $eleve = $this->eleveConnecte();

        return response($parcours->pdfLivret($eleve)->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $parcours->nomLivret($eleve) . '"',
        ]);
    }

    private function eleveConnecte(): \App\Models\Eleve
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isEleve()) abort(403);

        return $user->eleve ?? abort(404, 'Elève non trouvé.');
    }

    /**
     * Certificat de réussite (PDF) pour l'application mobile.
     */
    public function certificat(Request $request, $anneeScolaireId, \App\Services\ParcoursService $parcours)
    {
        $donnees = $parcours->certificat($this->eleveConnecte(), $anneeScolaireId);

        if (is_string($donnees)) {
            return response()->json(['error' => $donnees], 400);
        }

        return response($parcours->pdfCertificat($donnees)->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $parcours->nomCertificat($donnees) . '"',
        ]);
    }
}