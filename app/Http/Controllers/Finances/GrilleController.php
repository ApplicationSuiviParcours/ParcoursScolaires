<?php

namespace App\Http\Controllers\Finances;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Etablissement;
use App\Models\FraisEleve;
use App\Models\GrilleTarifaire;
use App\Models\TypeFrais;
use App\Services\FraisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Types de frais, tarifs et échéanciers.
 */
class GrilleController extends FinancesController
{
    public function __construct(private FraisService $frais)
    {
    }

    public function index(Request $request): View
    {
        $annee = $this->annee($request);

        return view('finances.tarifs', [
            'annee' => $annee,
            'types' => TypeFrais::query()->orderByDesc('actif')->orderBy('nom')->get(),
            'grilles' => GrilleTarifaire::query()->where('annee_scolaire_id', $annee->id)->with(['typeFrais', 'classe', 'echeances'])->get()
                ->sortBy(fn ($g) => [$g->typeFrais->nom, $g->portee]),
        ]);
    }

    public function enregistrerType(Request $request, ?TypeFrais $type = null): RedirectResponse
    {
        $donnees = $request->validateWithBag('type', [
            'nom' => ['required', 'string', 'max:100', Rule::unique('types_frais', 'nom')->where('etablissement_id', $request->user()->etablissement_id)->ignore($type?->id)],
            'categorie' => ['required', Rule::in(array_keys(TypeFrais::CATEGORIES))],
            'obligatoire' => ['required', 'boolean'],
            'actif' => ['nullable', 'boolean'],
        ], ['nom.required' => 'Le nom du frais est obligatoire.', 'nom.unique' => 'Ce frais existe déjà.']);

        $type ??= new TypeFrais();
        $type->fill($donnees)->save();

        return back()->with('success', "Frais « $type->nom » enregistré.");
    }

    public function create(Request $request): View
    {
        return $this->formulaire(new GrilleTarifaire(['annee_scolaire_id' => $this->annee($request)->id]));
    }

    public function edit(GrilleTarifaire $grille): View
    {
        return $this->formulaire($grille->load('echeances'));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->enregistrer($request, new GrilleTarifaire());
    }

    public function update(Request $request, GrilleTarifaire $grille): RedirectResponse
    {
        return $this->enregistrer($request, $grille);
    }

    public function destroy(GrilleTarifaire $grille): RedirectResponse
    {
        if (FraisEleve::query()->whereIn('echeance_id', $grille->echeances()->select('id'))->where('montant_paye', '>', 0)->exists()) {
            return back()->with('error', 'Des versements ont déjà été reçus sur ce tarif : modifiez-le au lieu de le supprimer.');
        }

        DB::transaction(function () use ($grille) {
            [$type, $annee] = [(int) $grille->type_frais_id, (int) $grille->annee_scolaire_id];
            FraisEleve::query()->whereIn('echeance_id', $grille->echeances()->select('id'))->delete();
            $grille->delete();
            $this->frais->synchroniserType($type, $annee);
        });

        return redirect()->route('finances.tarifs', ['annee' => $grille->annee_scolaire_id])->with('success', 'Tarif supprimé.');
    }

    private function formulaire(GrilleTarifaire $grille): View
    {
        $classes = Classe::query()->where('annee_scolaire_id', $grille->annee_scolaire_id)->orderBy('niveau')->orderBy('nom')->get();

        return view('finances.tarif', [
            'grille' => $grille,
            'annee' => AnneeScolaire::query()->findOrFail($grille->annee_scolaire_id),
            'types' => TypeFrais::query()->where(fn ($q) => $q->where('actif', true)->orWhere('id', $grille->type_frais_id))->orderBy('nom')->get(),
            'classes' => $classes,
            'niveaux' => $classes->pluck('niveau')->filter()->unique()->values(),
        ]);
    }

    private function enregistrer(Request $request, GrilleTarifaire $grille): RedirectResponse
    {
        $donnees = $request->validate([
            'annee_scolaire_id' => ['required', 'exists:annee_scolaires,id'],
            'type_frais_id' => ['required', 'exists:types_frais,id'],
            'portee' => ['required', 'in:ecole,niveau,classe'],
            'niveau' => ['required_if:portee,niveau', 'nullable', 'string', 'max:50'],
            'classe_id' => ['required_if:portee,classe', 'nullable', Rule::exists('classes', 'id')->where('annee_scolaire_id', $request->input('annee_scolaire_id'))->where('etablissement_id', $request->user()->etablissement_id)],
            'echeances' => ['required', 'array', 'min:1', 'max:12'],
            'echeances.*.libelle' => ['required', 'string', 'max:100'],
            'echeances.*.montant' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'echeances.*.date_limite' => ['required', 'date'],
        ], [
            'type_frais_id.required' => 'Choisissez le frais.',
            'niveau.required_if' => 'Choisissez le niveau.',
            'classe_id.required_if' => 'Choisissez la classe.',
            'echeances.required' => 'Ajoutez au moins une tranche.',
            'echeances.*.libelle.required' => 'Donnez un nom à chaque tranche.',
            'echeances.*.montant.*' => 'Le montant de chaque tranche doit être un nombre entier supérieur à zéro.',
            'echeances.*.date_limite.*' => 'Indiquez la date limite de chaque tranche.',
        ]);

        $niveau = $donnees['portee'] === 'niveau' ? $donnees['niveau'] : null;
        $classeId = $donnees['portee'] === 'classe' ? (int) $donnees['classe_id'] : null;

        $doublon = GrilleTarifaire::query()->where('annee_scolaire_id', $donnees['annee_scolaire_id'])->where('type_frais_id', $donnees['type_frais_id'])
            ->where('niveau', $niveau)->where('classe_id', $classeId)->when($grille->exists, fn ($q) => $q->whereKeyNot($grille->id))->exists();

        if ($doublon) {
            throw ValidationException::withMessages(['portee' => 'Un tarif existe déjà pour ce frais et ces classes : modifiez-le.']);
        }

        $nombre = DB::transaction(function () use ($grille, $donnees, $niveau, $classeId) {
            $ancien = $grille->exists ? [(int) $grille->getOriginal('type_frais_id'), (int) $grille->getOriginal('annee_scolaire_id')] : null;

            $grille->fill([
                'annee_scolaire_id' => $donnees['annee_scolaire_id'], 'type_frais_id' => $donnees['type_frais_id'],
                'niveau' => $niveau, 'classe_id' => $classeId, 'montant' => array_sum(array_column($donnees['echeances'], 'montant')),
            ])->save();

            $grille->echeances()->delete();

            foreach (collect($donnees['echeances'])->sortBy('date_limite')->values() as $i => $echeance) {
                $grille->echeances()->create($echeance + ['ordre' => $i + 1]);
            }

            $nombre = $this->frais->synchroniserType((int) $grille->type_frais_id, (int) $grille->annee_scolaire_id);

            if ($ancien && $ancien !== [(int) $grille->type_frais_id, (int) $grille->annee_scolaire_id]) {
                $this->frais->synchroniserType(...$ancien);
            }

            return $nombre;
        });

        $montant = Etablissement::courant()->montant($grille->montant);

        return redirect()->route('finances.tarifs', ['annee' => $grille->annee_scolaire_id])
            ->with('success', "Tarif enregistré ($montant) et appliqué à $nombre élève(s) déjà inscrit(s).");
    }
}
