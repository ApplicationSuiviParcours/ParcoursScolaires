<?php

namespace App\Http\Controllers\Plateforme;

use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use App\Models\User;
use App\Support\EtablissementCourant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Comptes administrateur et comptable d'un établissement.
 */
class CompteController extends Controller
{
    public function store(Request $request, Etablissement $etablissement, EtablissementCourant $courant): RedirectResponse
    {
        $donnees = $request->validateWithBag('compte', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(Etablissement::ROLES_GESTION)],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'e-mail est obligatoire.',
            'email.unique' => 'Cet e-mail est déjà utilisé par un autre compte.',
        ]);

        [$user, $motDePasse] = $courant->pour($etablissement, fn () => DB::transaction(function () use ($donnees) {
            $user = User::create($donnees + ['password' => User::genererMotDePasseProvisoire(), 'is_active' => true, 'email_verified_at' => now()]);
            $user->assignRole($donnees['role']);
            app(\App\Services\Journal::class)->roles($user, [], [$donnees['role']]);

            return [$user, $user->attribuerMotDePasseProvisoire()];
        }));

        $user->signalerMotDePasseProvisoire($motDePasse, $user->email);

        return back()->with('success', 'Compte créé. Notez le mot de passe provisoire : il ne sera plus affiché.');
    }

    public function reinitialiser(Etablissement $etablissement, User $user): RedirectResponse
    {
        $this->verifier($user);
        $user->signalerMotDePasseProvisoire($user->attribuerMotDePasseProvisoire(), $user->email);

        return back()->with('success', 'Nouveau mot de passe provisoire créé.');
    }

    public function basculer(Etablissement $etablissement, User $user): RedirectResponse
    {
        $this->verifier($user);
        $user->update(['is_active' => !$user->is_active]);

        if (!$user->is_active) {
            $user->tokens()->delete();
        }

        return back()->with('success', $user->is_active ? 'Compte réactivé.' : 'Compte désactivé.');
    }

    /** Les comptes des élèves, parents et enseignants restent gérés par leur école. */
    private function verifier(User $user): void
    {
        abort_unless($user->hasAnyRole(Etablissement::ROLES_GESTION), 404);
    }
}
