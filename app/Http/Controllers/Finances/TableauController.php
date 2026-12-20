<?php

namespace App\Http\Controllers\Finances;

use App\Models\Etablissement;
use App\Models\Paiement;
use App\Services\BilanFinancier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TableauController extends FinancesController
{
    public function index(Request $request, BilanFinancier $bilan): View
    {
        $annee = $this->annee($request);

        return view('finances.tableau', [
            'annee' => $annee,
            'totaux' => $bilan->annee($annee->id),
            'classes' => $bilan->parClasse($annee->id),
            'jour' => (int) Paiement::query()->valides()->whereDate('date_paiement', today())->sum('montant'),
            'mois' => (int) Paiement::query()->valides()->whereBetween('date_paiement', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])->sum('montant'),
            'derniers' => Paiement::query()->with('eleve')->latest('id')->limit(8)->get(),
        ]);
    }

    public function reglages(Request $request): RedirectResponse
    {
        $this->reserverAdministrateur($request);

        $donnees = $request->validate([
            'relance_jours' => ['nullable', 'integer', 'min:1', 'max:90'],
            'bloquer_bulletin' => ['nullable', 'boolean'],
            'bloquer_reinscription' => ['nullable', 'boolean'],
        ]);

        Etablissement::findOrFail($request->user()->etablissement_id)->update([
            'relance_jours' => $donnees['relance_jours'] ?? null,
            'bloquer_bulletin' => $request->boolean('bloquer_bulletin'),
            'bloquer_reinscription' => $request->boolean('bloquer_reinscription'),
        ]);

        return back()->with('success', 'Réglages des paiements enregistrés.');
    }
}
