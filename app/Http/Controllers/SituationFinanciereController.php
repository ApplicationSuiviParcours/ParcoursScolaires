<?php

namespace App\Http\Controllers;

use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\FraisEleve;
use App\Models\Paiement;
use App\Services\FraisService;
use App\Support\RecuPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Situation financière vue par la famille, sur le site et dans l'application mobile.
 * L'accès aux enfants est vérifié par le middleware enfant.du.parent.
 */
class SituationFinanciereController extends Controller
{
    public function __construct(private FraisService $frais)
    {
    }

    public function enfant(Request $request, Eleve $eleve): View
    {
        return $this->page($request, $eleve);
    }

    public function eleve(Request $request): View
    {
        return $this->page($request, $this->monDossier($request));
    }

    public function recuEnfant(Eleve $eleve, int $paiement)
    {
        return $this->recu($eleve, $paiement);
    }

    public function recuEleve(Request $request, int $paiement)
    {
        return $this->recu($this->monDossier($request), $paiement);
    }

    public function apiEnfant(Request $request, int $eleve_id): JsonResponse
    {
        return $this->json($request, Eleve::findOrFail($eleve_id));
    }

    public function apiEleve(Request $request): JsonResponse
    {
        return $this->json($request, $this->monDossier($request));
    }

    public function apiRecuEnfant(int $eleve_id, int $paiement)
    {
        return $this->recu(Eleve::findOrFail($eleve_id), $paiement);
    }

    private function monDossier(Request $request): Eleve
    {
        return $request->user()->eleve ?? abort(404);
    }

    private function recu(Eleve $eleve, int $paiementId)
    {
        $paiement = Paiement::query()->where('eleve_id', $eleve->id)->findOrFail($paiementId);

        return RecuPdf::creer($paiement)->stream("recu-$paiement->numero.pdf");
    }

    private function annees(Eleve $eleve)
    {
        return AnneeScolaire::query()->where(fn ($q) => $q->where('active', true)
            ->orWhereIn('id', FraisEleve::query()->where('eleve_id', $eleve->id)->select('annee_scolaire_id')))->orderByDesc('date_debut')->get();
    }

    private function annee(Request $request, $annees): ?AnneeScolaire
    {
        return $annees->firstWhere('id', $request->integer('annee')) ?? $annees->firstWhere('active', true) ?? $annees->first();
    }

    private function page(Request $request, Eleve $eleve): View
    {
        $annees = $this->annees($eleve);
        $annee = $this->annee($request, $annees);

        return view('famille.paiements', [
            'eleve' => $eleve, 'annees' => $annees, 'annee' => $annee,
            'situation' => $annee ? $this->frais->situation($eleve->id, $annee->id) : null,
            'espaceParent' => $request->user()->isParent(),
        ]);
    }

    private function json(Request $request, Eleve $eleve): JsonResponse
    {
        $annees = $this->annees($eleve);
        $annee = $this->annee($request, $annees);

        if (!$annee) {
            return response()->json(['annee' => null, 'annees' => [], 'totaux' => null, 'frais' => [], 'paiements' => []]);
        }

        $s = $this->frais->situation($eleve->id, $annee->id);

        return response()->json([
            'annee' => ['id' => $annee->id, 'nom' => $annee->nom],
            'annees' => $annees->map(fn ($a) => ['id' => $a->id, 'nom' => $a->nom]),
            'monnaie' => Etablissement::courant()->monnaie,
            'totaux' => ['du' => $s['du'], 'paye' => $s['paye'], 'reste' => $s['reste'], 'retard' => $s['retard'], 'avance' => $s['avance'], 'reduction' => $s['reduction']],
            'bulletins_bloques' => Etablissement::courant()->bloquer_bulletin && $s['retard'] > 0,
            'frais' => $s['lignes']->map(fn (FraisEleve $f) => [
                'id' => $f->id, 'libelle' => $f->libelle, 'montant' => $f->montant_net, 'paye' => $f->montant_paye, 'reste' => $f->reste,
                'date_limite' => $f->date_limite->toDateString(), 'statut' => $f->statut, 'statut_libelle' => FraisEleve::STATUTS[$f->statut], 'jours_de_retard' => $f->jours_de_retard,
            ])->values(),
            'paiements' => $s['paiements']->map(fn (Paiement $p) => [
                'id' => $p->id, 'numero' => $p->numero, 'date' => $p->date_paiement->toDateString(), 'montant' => $p->montant,
                'mode' => $p->mode_libelle, 'statut' => $p->statut, 'detail' => $p->detail,
            ])->values(),
        ]);
    }
}
