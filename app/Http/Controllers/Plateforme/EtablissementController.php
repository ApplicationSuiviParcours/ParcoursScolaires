<?php

namespace App\Http\Controllers\Plateforme;

use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use App\Models\Formule;
use App\Services\AbonnementService;
use App\Services\SauvegardeService;
use App\Services\TableauPlateforme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EtablissementController extends Controller
{
    public function index(Request $request, TableauPlateforme $tableau): View
    {
        $recherche = trim((string) $request->query('q'));

        $etablissements = Etablissement::query()
            ->withCount(['eleves', 'enseignants', 'classes'])
            ->when($recherche !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nom', 'like', "%$recherche%")
                ->orWhere('sigle', 'like', "%$recherche%")
                ->orWhere('ville', 'like', "%$recherche%")
                ->orWhere('prefixe_matricule', 'like', "%$recherche%")))
            ->orderBy('nom')
            ->paginate(\App\Support\Pagination::parPage())
            ->withQueryString();

        return view('plateforme.index', [
            'etablissements' => $etablissements,
            'abonnements' => app(AbonnementService::class)->situations($etablissements->getCollection()->pluck('id')),
            'bilan' => $tableau->pour($etablissements->getCollection()),
            'totaux' => $tableau->totaux(),
            'recherche' => $recherche,
            'sauvegarde' => app(SauvegardeService::class)->etat(),
            'total' => Etablissement::count(),
            'actifs' => Etablissement::where('actif', true)->count(),
        ]);
    }

    public function create(): View
    {
        return view('plateforme.formulaire', ['etablissement' => new Etablissement()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $etablissement = Etablissement::create($this->valider($request));

        return redirect()->route('plateforme.etablissements.show', $etablissement)
            ->with('success', 'Établissement créé. Ajoutez maintenant le compte de son administrateur.');
    }

    public function show(Etablissement $etablissement): View
    {
        return view('plateforme.show', [
            'etablissement' => $etablissement->loadCount(['eleves', 'enseignants', 'parents', 'classes']),
            'situation' => app(AbonnementService::class)->situation($etablissement->id),
            'abonnements' => $etablissement->abonnements()->orderByDesc('debut')->orderByDesc('id')->get(),
            'formules' => Formule::query()->where('actif', true)->orderBy('prix')->get(),
            'comptes' => $etablissement->gestionnaires()->with('roles')->orderBy('name')->get(),
        ]);
    }

    public function edit(Etablissement $etablissement): View
    {
        return view('plateforme.formulaire', ['etablissement' => $etablissement]);
    }

    public function update(Request $request, Etablissement $etablissement): RedirectResponse
    {
        $etablissement->update($this->valider($request, $etablissement));

        return redirect()->route('plateforme.etablissements.show', $etablissement)->with('success', 'Établissement mis à jour.');
    }

    public function basculer(Etablissement $etablissement): RedirectResponse
    {
        $etablissement->update(['actif' => !$etablissement->actif]);

        return back()->with('success', $etablissement->actif
            ? 'Établissement réactivé : ses utilisateurs peuvent se connecter.'
            : 'Établissement désactivé : ses utilisateurs ne peuvent plus se connecter. Ses données sont conservées.');
    }

    public function destroy(Etablissement $etablissement): RedirectResponse
    {
        if (!$etablissement->supprimable()) {
            return back()->with('error', 'Cet établissement contient des données scolaires : il peut seulement être désactivé.');
        }

        DB::transaction(function () use ($etablissement) {
            foreach ($etablissement->users()->get() as $user) {
                $user->tokens()->delete();
                $user->roles()->detach();
            }
            $etablissement->users()->toBase()->delete();
            $etablissement->matieres()->toBase()->delete();
            $etablissement->anneesScolaires()->toBase()->delete();
            $etablissement->delete();
        });

        return redirect()->route('plateforme.etablissements.index')->with('success', 'Établissement supprimé.');
    }

    private function valider(Request $request, ?Etablissement $etablissement = null): array
    {
        $request->merge(['prefixe_matricule' => strtoupper(trim((string) $request->input('prefixe_matricule')))]);

        return $request->validate(
            Etablissement::reglesIdentite() + Etablissement::reglePrefixe($etablissement),
            Etablissement::messagesIdentite() + Etablissement::messagesPrefixe()
        );
    }
}
