<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Mon compte : une seule page (informations, mot de passe et, pour un enseignant, ses classes).
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('profile.show', [
            'user' => $user,
            'enseignant' => $user->isEnseignant() ? $user->enseignant?->load(['enseignantMatiereClasses.classe:id,nom', 'enseignantMatiereClasses.matiere:id,nom']) : null,
            'dernierAdmin' => $this->dernierAdministrateur($user),
        ]);
    }

    /** Ancienne adresse : la modification se fait sur la page du compte. */
    public function edit(): RedirectResponse
    {
        return Redirect::to(route('profile.show') . '#informations');
    }
    /**
     * Mettre à jour les informations du profil.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.show')->with('success', 'Profil mis à jour avec succès.');
    }

    /**
     * Même page que le compte ; c'est la seule ouverte tant que le mot de passe est provisoire
     * (voir ExigerMotDePasseDefinitif), et elle ne montre alors que le changement de mot de passe.
     */
    public function password(Request $request): View
    {
        return $this->show($request);
    }
    /**
     * Mettre à jour le mot de passe.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'new_password.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.',
        ]);

        $user = $request->user();
        $etaitProvisoire = $user->must_change_password;

        $user->update([
            'password' => Hash::make($request->new_password),
            'must_change_password' => false,
        ]);
        $user->tokens()->delete();

        return Redirect::route($etaitProvisoire ? 'dashboard' : 'profile.show')
            ->with('success', 'Mot de passe modifié avec succès.');
    }

    /**
     * Supprimer le compte de l'utilisateur.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($this->dernierAdministrateur($user)) {
            return Redirect::route('profile.show')->withErrors(['password' => 'Vous êtes le dernier administrateur actif de l\'école : nommez d\'abord un autre administrateur.'], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('success', 'Votre compte a été supprimé avec succès.');
    }

    private function dernierAdministrateur($user): bool
    {
        return $user->isAdmin() && $user->is_active
            && \App\Models\User::role('administrateur')->where('is_active', true)->count() <= 1;
    }
}
