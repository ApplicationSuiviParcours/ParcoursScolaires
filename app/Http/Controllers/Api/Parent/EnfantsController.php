<?php

namespace App\Http\Controllers\Api\Parent;

use App\Services\CalculBulletinService;
use App\Http\Controllers\Controller;
use App\Http\Resources\EleveResource;
use App\Models\ParentEleve;
use App\Models\Eleve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class EnfantsController extends Controller
{
    /**
     * List all enfants for authenticated parent.
     */
    public function index(): AnonymousResourceCollection
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isParent()) {
            abort(403, 'Accès réservé aux parents.');
        }

        $parentEleve = ParentEleve::query()->whereHas('user', fn($q) => $q->where('id', $user->id))->first();
        if (!$parentEleve) {
            return EleveResource::collection(collect([]));
        }

        $enfants = $parentEleve->eleves()
            ->with(['classe', 'inscriptionActive.classe.anneeScolaire'])
            ->orderBy('nom', 'asc')
            ->paginate(20);

        // Add quick stats per enfant
        $calcul = app(CalculBulletinService::class);
        $enfants->getCollection()->transform(function ($eleve) use ($calcul) {
            $classeId = $eleve->inscriptionActive?->classe_id ?? $eleve->classe_id;
            $moyenneClasse = ($classeId ? $calcul->moyenneClasse($classeId) : null) ?? 'N/A';
            $eleve->setAttribute('quick_stats', [
                'moyenne' => $calcul->moyenneActuelle($eleve->id) ?? 0,
                'moyenne_classe' => $moyenneClasse,
                'absences' => $eleve->absences()->count(),
                'bulletins' => $eleve->bulletins()->count(),
            ]);
            return $eleve;
        });

        return EleveResource::collection($enfants)->additional([
            'stats' => [
                'total_enfants' => $enfants->total(),
            ],
        ]);
    }

    /**
     * Parcours scolaire complet d'un enfant.
     */
    public function parcoursEnfant(Request $request, $eleve_id, \App\Services\ParcoursService $parcours): JsonResponse
    {
        $eleve = $this->enfant($eleve_id);

        return response()->json($parcours->json($eleve, url("/api/parent/eleve/$eleve->id/parcours/livret"), fn ($annee) => url("/api/parent/eleve/$eleve->id/parcours/$annee/certificat")));
    }

    /** Livret de parcours (PDF) d'un enfant pour l'application mobile. */
    public function livret(Request $request, $eleve_id, \App\Services\ParcoursService $parcours)
    {
        $eleve = $this->enfant($eleve_id);

        return response($parcours->pdfLivret($eleve)->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $parcours->nomLivret($eleve) . '"',
        ]);
    }

    private function enfant($eleveId): Eleve
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isParent()) {
            abort(403, 'Accès réservé aux parents.');
        }

        $eleve = Eleve::find($eleveId) ?? abort(404, 'Enfant non trouvé.');

        $parentEleve = ParentEleve::query()->whereHas('user', fn ($q) => $q->where('id', $user->id))->first();
        if (!$parentEleve || !$parentEleve->eleves()->where('eleve_id', $eleve->id)->exists()) {
            abort(403, 'Vous n\'avez pas accès au parcours de cet élève.');
        }

        return $eleve;
    }

    /**
     * Certificat de réussite (PDF) d'un enfant pour l'application mobile.
     */
    public function certificat(Request $request, $eleve_id, $anneeScolaireId, \App\Services\ParcoursService $parcours)
    {
        $donnees = $parcours->certificat($this->enfant($eleve_id), $anneeScolaireId);

        if (is_string($donnees)) {
            return response()->json(['error' => $donnees], 400);
        }

        return response($parcours->pdfCertificat($donnees)->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $parcours->nomCertificat($donnees) . '"',
        ]);
    }
}