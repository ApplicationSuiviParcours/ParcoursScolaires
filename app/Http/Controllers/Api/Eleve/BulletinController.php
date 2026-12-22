<?php

namespace App\Http\Controllers\Api\Eleve;

use App\Http\Controllers\Controller;
use App\Http\Resources\BulletinResource;
use App\Models\Bulletin;
use App\Models\Eleve;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\CalculBulletinService;
use Illuminate\Support\Facades\Auth;

class BulletinController extends Controller
{
    /**
     * List own bulletins with filters.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isEleve()) abort(403);

        $eleve = $user->eleve;
        if (!$eleve) abort(404);

        $query = Bulletin::query()->where('eleve_id', $eleve->id)
            ->with(['classe', 'anneeScolaire']);

        if ($request->filled('periode')) $query->where('periode', $request->periode);
        if ($request->filled('annee_scolaire_id')) $query->where('annee_scolaire_id', $request->annee_scolaire_id);

        $bulletins = $query->orderBy('date_bulletin', 'desc')->get();

        $periodes = Bulletin::query()->where('eleve_id', $eleve->id)->distinct('periode')->pluck('periode');

        return response()->json([
            'bulletins' => BulletinResource::collection($bulletins),
            'stats' => [
                'total' => Bulletin::query()->where('eleve_id', $eleve->id)->count(),
                'moyenne_globale' => round(Bulletin::query()->where('eleve_id', $eleve->id)->avg('moyenne_generale') ?? 0, 2),
            ],
            'filters' => ['periodes' => $periodes],
            'blocage' => Bulletin::messageBlocage($eleve->id),
        ]);
    }

    /**
     * Show own bulletin details with notes.
     */
    public function show($bulletin_id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isEleve()) abort(403);

        $bulletin = Bulletin::query()->with(['classe', 'anneeScolaire'])->findOrFail($bulletin_id);
        if ($bulletin->eleve->user_id != $user->id) abort(403);

        $finalNotes = collect(app(CalculBulletinService::class)->pourBulletin($bulletin)['matieres'])
            ->map(fn ($m) => [
                'note' => $m['moyenne'],
                'matiere_nom' => $m['matiere_nom'],
                'nom' => $m['matiere_nom'],
                'coefficient' => $m['coefficient'],
                'appreciation' => $this->getAppreciation($m['moyenne']),
                'total_evaluations' => count($m['notes']),
            ])
            ->values()
            ->all();

        // 3. Calcul de la moyenne de classe et effectif
        $moyenneClasse = $bulletin->moyenne_classe;
        if (!$moyenneClasse || $moyenneClasse == 0) {
            $moyenneClasse = Bulletin::query()
                ->where('classe_id', $bulletin->classe_id)
                ->where('annee_scolaire_id', $bulletin->annee_scolaire_id)
                ->where('periode', $bulletin->periode)
                ->avg('moyenne_generale') ?? 0;
        }

        $effectifClasse = $bulletin->effectif_classe;
        if (!$effectifClasse || $effectifClasse == 0) {
            $effectifClasse = Bulletin::query()
                ->where('classe_id', $bulletin->classe_id)
                ->where('annee_scolaire_id', $bulletin->annee_scolaire_id)
                ->where('periode', $bulletin->periode)
                ->count();
        }

        // 4. Format de réponse plat et complet
        return response()->json([
            'data' => [
                'id' => $bulletin->id,
                'periode' => $bulletin->periode,
                'date_bulletin' => $bulletin->date_bulletin ? $bulletin->date_bulletin->format('Y-m-d') : null,
                'moyenne_generale' => round((float)$bulletin->moyenne_generale, 2),
                'moyenne_classe' => round((float)$moyenneClasse, 2),
                'ecart_classe' => round((float)$bulletin->moyenne_generale - (float)$moyenneClasse, 2),
                'effectif_classe' => (int)$effectifClasse,
                'rang' => (int)$bulletin->rang,
                'appreciation' => $bulletin->appreciation_generale ?? $bulletin->appreciation ?? 'Bon travail global',
                'notes' => $finalNotes,
                'classe' => ['nom' => $bulletin->classe->nom],
                'annee_scolaire' => ['nom' => $bulletin->anneeScolaire->nom]
            ]
        ]);
    }

    /**
     * Helper to get appreciation based on grade.
     */
    private function getAppreciation(float $moyenne): string
    {
        if ($moyenne >= 16) return 'Excellent';
        if ($moyenne >= 14) return 'Très Bien';
        if ($moyenne >= 12) return 'Bien';
        if ($moyenne >= 10) return 'Passable';
        return 'Insuffisant';
    }

    /** Bulletin officiel en PDF, pour l'application mobile. */
    public function pdf($bulletin_id, \App\Services\BulletinDocument $document)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isEleve()) abort(403);

        $bulletin = Bulletin::query()->with('eleve')->findOrFail($bulletin_id);
        if ($bulletin->eleve?->user_id != $user->id) abort(403);

        return $document->reponsePdf($bulletin);
    }
}
