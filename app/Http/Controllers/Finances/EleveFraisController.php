<?php

namespace App\Http\Controllers\Finances;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\FraisEleve;
use App\Models\Inscription;
use App\Models\TypeFrais;
use App\Services\BilanFinancier;
use App\Services\FraisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EleveFraisController extends FinancesController
{
    public function __construct(private FraisService $frais)
    {
    }

    public function index(Request $request, BilanFinancier $bilan): View
    {
        $annee = $this->annee($request);
        $recherche = trim((string) $request->query('q'));

        $eleves = $bilan->eleves($annee->id)
            ->when($recherche !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nom', 'like', "%$recherche%")->orWhere('prenom', 'like', "%$recherche%")->orWhere('matricule', 'like', "%$recherche%")))
            ->when($request->integer('classe'), fn ($q, $c) => $q->whereHas('inscriptions', fn ($q) => $q->actives()->where('annee_scolaire_id', $annee->id)->where('classe_id', $c)))
            ->when($request->query('etat') === 'retard', fn ($q) => $q->whereIn('eleves.id', FraisEleve::query()->enRetard()->where('annee_scolaire_id', $annee->id)->select('eleve_id')))
            ->when($request->query('etat') === 'solde', fn ($q) => $q->whereNotIn('eleves.id', FraisEleve::query()->nonSoldes()->where('annee_scolaire_id', $annee->id)->select('eleve_id')))
            ->paginate(\App\Support\Pagination::parPage())->withQueryString();

        return view('finances.eleves', [
            'annee' => $annee,
            'eleves' => $eleves,
            'classes' => Classe::query()->where('annee_scolaire_id', $annee->id)->orderBy('niveau')->orderBy('nom')->get(),
        ]);
    }

    public function show(Request $request, Eleve $eleve): View
    {
        $annee = $this->annee($request);

        return view('finances.eleve', [
            'annee' => $annee,
            'eleve' => $eleve,
            'inscription' => $this->inscription($eleve, $annee->id),
            'situation' => $this->frais->situation($eleve->id, $annee->id),
            'types' => TypeFrais::query()->where('actif', true)->orderBy('nom')->get(),
            'cle' => (string) Str::uuid(),
        ]);
    }

    public function souscrire(Request $request, Eleve $eleve): RedirectResponse
    {
        $annee = $this->annee($request);
        $donnees = $request->validateWithBag('frais', ['type_frais_id' => ['required', 'exists:types_frais,id']]);
        $inscription = $this->inscription($eleve, $annee->id)
            ?? throw ValidationException::withMessages(['type_frais_id' => 'Cet élève n\'est pas inscrit cette année.'])->errorBag('frais');

        $this->frais->souscrire($eleve, TypeFrais::findOrFail($donnees['type_frais_id']), $inscription);

        return back()->with('success', 'Frais ajouté à l\'élève.');
    }

    public function ponctuel(Request $request, Eleve $eleve): RedirectResponse
    {
        $annee = $this->annee($request);
        $donnees = $request->validateWithBag('frais', [
            'type_frais_id' => ['required', 'exists:types_frais,id'],
            'libelle' => ['required', 'string', 'max:150'],
            'montant' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'date_limite' => ['required', 'date'],
        ]);

        $this->frais->ajouterPonctuel($eleve, $annee->id, TypeFrais::findOrFail($donnees['type_frais_id']), $donnees['libelle'], (int) $donnees['montant'], $donnees['date_limite']);

        return back()->with('success', 'Frais ponctuel ajouté.');
    }

    public function reduire(Request $request, FraisEleve $frais): RedirectResponse
    {
        $this->reserverAdministrateur($request);

        $donnees = $request->validateWithBag('reduction', [
            'reduction' => ['required', 'integer', 'min:0', "max:$frais->montant"],
            'motif_reduction' => ['required_unless:reduction,0', 'nullable', 'string', 'max:255'],
        ], [
            'reduction.max' => 'La réduction ne peut pas dépasser le montant du frais.',
            'motif_reduction.required_unless' => 'Indiquez le motif (fratrie, enfant du personnel, bourse…).',
        ]);

        $this->frais->reduire($frais, (int) $donnees['reduction'], $donnees['motif_reduction'] ?? null, $request->user()->name);

        return back()->with('success', 'Réduction enregistrée.');
    }

    public function retirer(FraisEleve $frais): RedirectResponse
    {
        $this->frais->retirer($frais);

        return back()->with('success', 'Frais retiré.');
    }

    private function inscription(Eleve $eleve, int $anneeId): ?Inscription
    {
        return Inscription::query()->actives()->where('eleve_id', $eleve->id)->where('annee_scolaire_id', $anneeId)->with('classe')->first();
    }
}
