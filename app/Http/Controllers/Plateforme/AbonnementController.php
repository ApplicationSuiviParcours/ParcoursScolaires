<?php

namespace App\Http\Controllers\Plateforme;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\Etablissement;
use App\Models\Formule;
use App\Services\AbonnementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AbonnementController extends Controller
{
    public function formules(): View
    {
        return view('plateforme.formules', [
            'formules' => Formule::query()->orderByDesc('actif')->orderBy('prix')->get(),
            'recettes' => Abonnement::query()->valides()->whereYear('created_at', now()->year)->sum('montant'),
        ]);
    }

    public function enregistrerFormule(Request $request, ?Formule $formule = null): RedirectResponse
    {
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:60', Rule::unique('formules', 'nom')->ignore($formule?->id)],
            'prix' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'duree_mois' => ['required', 'integer', 'min:1', 'max:60'],
            'max_eleves' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'actif' => ['nullable', 'boolean'],
        ], ['nom.unique' => 'Une formule porte déjà ce nom.', 'prix.*' => 'Le prix doit être un nombre entier.', 'duree_mois.*' => 'La durée va de 1 à 60 mois.', 'max_eleves.*' => 'Le nombre d\'élèves doit être un entier, ou rester vide s\'il n\'y a pas de limite.']);

        $formule ??= new Formule();
        $formule->fill($donnees + ['max_eleves' => null])->save();

        return back()->with('success', "Formule « $formule->nom » enregistrée. Les abonnements en cours gardent leurs conditions.");
    }

    public function store(Request $request, Etablissement $etablissement, AbonnementService $service): RedirectResponse
    {
        $donnees = $request->validateWithBag('abonnement', [
            'formule_id' => ['required', Rule::exists('formules', 'id')->where('actif', true)],
            'debut' => ['required', 'date', 'after:2020-01-01', 'before:' . now()->addYears(3)->toDateString()],
            'montant' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'mode' => ['required', Rule::in(array_keys(Abonnement::MODES))],
            'reference' => ['nullable', 'string', 'max:100'],
        ], ['formule_id.*' => 'Choisissez une formule.', 'montant.*' => 'Le montant doit être un nombre entier.']);

        $abonnement = $service->souscrire($etablissement, Formule::findOrFail($donnees['formule_id']), $donnees, $request->user());

        return back()->with('success', 'Abonnement enregistré jusqu\'au ' . $abonnement->fin->format('d/m/Y') . ' inclus.');
    }

    public function annuler(Request $request, Etablissement $etablissement, Abonnement $abonnement): RedirectResponse
    {
        $donnees = $request->validateWithBag('abonnement', ['motif' => ['required', 'string', 'min:5', 'max:255']], ['motif.*' => 'Expliquez l\'annulation en quelques mots.']);
        abort_if($abonnement->annule_le !== null, 409, 'Cet abonnement est déjà annulé.');
        $abonnement->update(['annule_le' => now(), 'annule_par' => $request->user()->name, 'annule_motif' => $donnees['motif']]);

        return back()->with('success', 'Abonnement annulé.');
    }
}
