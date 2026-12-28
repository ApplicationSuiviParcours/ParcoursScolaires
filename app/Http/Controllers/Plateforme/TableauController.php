<?php

namespace App\Http\Controllers\Plateforme;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\DemandeDemo;
use App\Models\Etablissement;
use App\Models\JournalAction;
use App\Services\AbonnementService;
use App\Services\SauvegardeService;
use App\Services\TableauPlateforme;
use App\Support\Statistiques;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Tableau de bord du super administrateur : toute la plateforme en un coup d'œil,
 * et les écoles qui demandent une action (abonnement, nouvelle année, démo…).
 */
class TableauController extends Controller
{
    public function __invoke(TableauPlateforme $tableau, AbonnementService $abonnements, SauvegardeService $sauvegarde): View
    {
        $etablissements = Etablissement::query()->orderBy('nom')->get();
        $actives = $etablissements->where('actif', true);
        $situations = $abonnements->situations($etablissements->pluck('id'));
        $bilan = $tableau->pour($actives);

        // Abonnements : regroupés en quatre états pour l'anneau
        $etats = collect($situations)->only($actives->pluck('id'))->countBy('etat');

        // Écoles dont l'année active manque ou est terminée
        $anneesActives = DB::table('annee_scolaires')->whereIn('etablissement_id', $actives->pluck('id'))->where('active', true)
            ->get(['etablissement_id', 'nom', 'date_fin'])->keyBy('etablissement_id');
        $sansAnnee = $actives->map(function (Etablissement $e) use ($anneesActives) {
            $annee = $anneesActives->get($e->id);
            $raison = match (true) {
                ! $annee => 'Aucune année scolaire active',
                $annee->date_fin && $annee->date_fin < today()->toDateString() => 'Année ' . $annee->nom . ' terminée le ' . \Carbon\Carbon::parse($annee->date_fin)->format('d/m/Y'),
                default => null,
            };

            return $raison ? ['etablissement' => $e, 'raison' => $raison] : null;
        })->filter()->values();

        $aSurveiller = $actives->filter(fn ($e) => in_array($situations[$e->id]['etat'], ['bientot', 'tolerance', 'expire'], true))
            ->sortBy(fn ($e) => $situations[$e->id]['fin'])->values();

        $mois = Statistiques::douzeDerniersMois();

        return view('plateforme.tableau', [
            'total' => $etablissements->count(),
            'actives' => $actives->count(),
            'totaux' => $tableau->totaux(),
            'situations' => $situations,
            'abonnementsEtats' => [
                ['Actifs', ($etats['actif'] ?? 0) + ($etats['a_venir'] ?? 0), 'vert'],
                ['Fin proche', $etats['bientot'] ?? 0, 'orange'],
                ['Terminés', ($etats['tolerance'] ?? 0) + ($etats['expire'] ?? 0), 'rouge'],
                ['Sans abonnement', $etats['libre'] ?? 0, 'gris'],
            ],
            'aSurveiller' => $aSurveiller,
            'sansAnnee' => $sansAnnee,
            'revenusMois' => Statistiques::parMois(
                Abonnement::withoutGlobalScopes()->valides()->where('debut', '>=', reset($mois)->toDateString())->get(['debut', 'montant'])
                    ->map(fn ($a) => [$a->debut, (int) $a->montant]), $mois),
            'nouvellesEcoles' => Statistiques::parMois($etablissements->map(fn ($e) => [$e->created_at, 1]), $mois),
            'elevesParEcole' => $actives->mapWithKeys(fn ($e) => [($e->sigle ?: $e->nom) => $bilan[$e->id]['inscrits']])
                ->filter()->sortDesc()->take(8)->all(),
            'demandesEnAttente' => DemandeDemo::query()->whereNull('traitee_le')->count(),
            'demandes' => DemandeDemo::query()->latest()->limit(4)->get(),
            'journal' => JournalAction::query()->with('etablissement:id,nom,sigle')->latest('created_at')->limit(6)->get(),
            'sauvegarde' => $sauvegarde->etat(),
            'monnaie' => config('abonnement.monnaie', 'FCFA'),
        ]);
    }
}
