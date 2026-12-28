<?php

namespace App\Http\Controllers\Finances;

use App\Exports\TableauExport;
use App\Models\Classe;
use App\Models\FraisEleve;
use App\Services\BilanFinancier;
use App\Services\RelanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class RetardController extends FinancesController
{
    public function index(Request $request, BilanFinancier $bilan): View
    {
        $annee = $this->annee($request);

        return view('finances.retards', [
            'annee' => $annee,
            'eleves' => $this->requete($request, $bilan, $annee->id)->with('parents')->paginate(\App\Support\Pagination::parPage())->withQueryString(),
            'total' => $bilan->annee($annee->id)['retard'],
            'classes' => Classe::query()->where('annee_scolaire_id', $annee->id)->orderBy('niveau')->orderBy('nom')->get(),
        ]);
    }

    public function exporter(Request $request, BilanFinancier $bilan)
    {
        $annee = $this->annee($request);
        $lignes = $this->requete($request, $bilan, $annee->id)->with('parents')->get()->map(fn ($e) => [
            (string) $e->matricule, $e->nom_complet, $e->inscriptions->first()?->classe?->nom, (int) $e->retard,
            (int) Carbon::parse($e->retard_depuis)->diffInDays(today()), $e->parents->map(fn ($p) => "$p->prenom $p->nom")->implode(', '), $e->parents->pluck('telephone')->filter()->implode(', '),
        ])->all();

        return Excel::download(new TableauExport(['Matricule', 'Élève', 'Classe', 'Montant en retard', 'Jours de retard', 'Parents', 'Téléphone'], $lignes), 'retards-' . today()->toDateString() . '.xlsx');
    }

    public function relancer(Request $request, RelanceService $relance): RedirectResponse
    {
        $annee = $this->annee($request);
        $donnees = $request->validate(['eleves' => ['required', 'array', 'max:500'], 'eleves.*' => ['integer', 'exists:eleves,id']], ['eleves.required' => 'Cochez au moins un élève à relancer.']);

        $r = $relance->relancer(FraisEleve::query()->enRetard()->where('annee_scolaire_id', $annee->id)->whereIn('eleve_id', $donnees['eleves']));

        return back()->with('success', "{$r['eleves']} élève(s) relancé(s) : {$r['parents']} parent(s) prévenu(s)." . ($r['sans_parent'] ? " {$r['sans_parent']} élève(s) sans parent ayant un compte." : ''));
    }

    private function requete(Request $request, BilanFinancier $bilan, int $anneeId)
    {
        return $bilan->eleves($anneeId)
            ->whereIn('eleves.id', FraisEleve::query()->enRetard()->where('annee_scolaire_id', $anneeId)->select('eleve_id'))
            ->when($request->integer('classe'), fn ($q, $c) => $q->whereHas('inscriptions', fn ($q) => $q->actives()->where('annee_scolaire_id', $anneeId)->where('classe_id', $c)))
            ->reorder('retard_depuis')->orderBy('eleves.nom');
    }
}
