<?php

namespace App\Http\Controllers\Api\Parent;

use App\Http\Controllers\Controller;
use App\Http\Resources\BulletinResource;
use App\Models\Bulletin;
use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Services\CalculBulletinService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class BulletinController extends Controller
{
    /**
     * List bulletins for child's eleve_id, with filters.
     */
    public function index(Request $request, $eleve_id): \Illuminate\Http\Resources\Json\AnonymousResourceCollection
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isParent()) abort(403);

        $eleve = Eleve::findOrFail($eleve_id);

        $query = Bulletin::query()->where('eleve_id', $eleve_id)
            ->with(['classe', 'anneeScolaire']);

        if ($request->filled('periode')) $query->where('periode', $request->periode);
        if ($request->filled('annee_scolaire_id')) $query->where('annee_scolaire_id', $request->annee_scolaire_id);

        $bulletins = $query->orderBy('date_bulletin', 'desc')->paginate(12);

        $periodes = Bulletin::query()->where('eleve_id', $eleve_id)->distinct('periode')->pluck('periode');
        $annees = AnneeScolaire::query()->whereIn('id', Bulletin::query()->where('eleve_id', $eleve_id)->distinct('annee_scolaire_id')->pluck('annee_scolaire_id'))->get(['id', 'nom']);

        return BulletinResource::collection($bulletins)->additional([
            'stats' => [
                'total' => Bulletin::query()->where('eleve_id', $eleve_id)->count(),
                'moyenne_globale' => round(Bulletin::query()->where('eleve_id', $eleve_id)->avg('moyenne_generale') ?? 0, 2),
            ],
            'filters' => ['periodes' => $periodes, 'annees' => $annees],
            'blocage' => Bulletin::messageBlocage((int) $eleve_id),
        ]);
    }

    /**
     * Show bulletin details with notes.
     */
    public function show($eleve_id, $bulletin_id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isParent()) abort(403);

        $bulletin = Bulletin::query()->with(['classe', 'anneeScolaire'])->findOrFail($bulletin_id);
        if ($bulletin->eleve_id != $eleve_id) abort(404);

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

        $bulletin->setAttribute('notes_manuelles', $finalNotes);
        $moyenneGenerale = $bulletin->moyenne_generale ?? 0;
        $bulletin->setAttribute('moyenne_generale', $moyenneGenerale);

        $moyenneClasse = $bulletin->moyenne_classe;
        if (!$moyenneClasse || $moyenneClasse == 0) {
            $moyenneClasse = Bulletin::query()
                ->where('classe_id', $bulletin->classe_id)
                ->where('annee_scolaire_id', $bulletin->annee_scolaire_id)
                ->where('periode', $bulletin->periode)
                ->avg('moyenne_generale') ?? 0;
            $bulletin->setAttribute('moyenne_classe', round((float)$moyenneClasse, 2));
        }

        $effectifClasse = $bulletin->effectif_classe;
        if (!$effectifClasse || $effectifClasse == 0) {
            $effectifClasse = Bulletin::query()
                ->where('classe_id', $bulletin->classe_id)
                ->where('annee_scolaire_id', $bulletin->annee_scolaire_id)
                ->where('periode', $bulletin->periode)
                ->count();
            $bulletin->setAttribute('effectif_classe', $effectifClasse);
        }

        $ecartClasse = $bulletin->ecart_classe;
        if (!$ecartClasse || $ecartClasse == 0) {
            $bulletin->setAttribute('ecart_classe', round((float)$moyenneGenerale - (float)$moyenneClasse, 2));
        }

        return response()->json(new BulletinResource($bulletin));
    }

    private function getAppreciation(float $moyenne): string
    {
        if ($moyenne >= 16) return 'Excellent';
        if ($moyenne >= 14) return 'Très Bien';
        if ($moyenne >= 12) return 'Bien';
        if ($moyenne >= 10) return 'Passable';
        return 'Insuffisant';
    }

    /** Bulletin officiel de l'enfant en PDF, pour l'application mobile. */
    public function pdf($eleve_id, $bulletin_id, \App\Services\BulletinDocument $document)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isParent()) abort(403);

        $bulletin = Bulletin::query()->findOrFail($bulletin_id);
        if ($bulletin->eleve_id != $eleve_id) abort(404);

        return $document->reponsePdf($bulletin);
    }
}
