<?php

namespace App\Http\Controllers\Plateforme;

use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EtablissementController extends Controller
{
    public function index(Request $request): View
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
            ->paginate(20)
            ->withQueryString();

        return view('plateforme.index', [
            'etablissements' => $etablissements,
            'recherche' => $recherche,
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

        return $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'sigle' => ['nullable', 'string', 'max:30'],
            'type' => ['required', Rule::in(array_keys(Etablissement::TYPES))],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'site_web' => ['nullable', 'url:http,https', 'max:255'],
            'numero_autorisation' => ['nullable', 'string', 'max:100'],
            'prefixe_matricule' => ['required', 'regex:/^[A-Z0-9]{2,10}$/', Rule::unique('etablissements', 'prefixe_matricule')->ignore($etablissement?->id)],
        ], [
            'nom.required' => 'Le nom de l\'établissement est obligatoire.',
            'prefixe_matricule.required' => 'Le préfixe des matricules est obligatoire.',
            'prefixe_matricule.regex' => 'Le préfixe doit contenir de 2 à 10 lettres ou chiffres, sans accent ni espace.',
            'prefixe_matricule.unique' => 'Ce préfixe est déjà utilisé par un autre établissement.',
            'site_web.url' => 'Le site web doit commencer par http:// ou https://.',
        ]);
    }
}
