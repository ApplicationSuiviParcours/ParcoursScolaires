<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;

use App\Services\ConnexionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Connexion par matricule (ou email pour un administrateur) et mot de passe.
     */
    public function login(LoginRequest $request, ConnexionService $connexion): JsonResponse
    {
        $identifiant = trim($request->input('credential'));
        $cle = 'api-login|' . Str::lower($identifiant) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($cle, 5)) {
            throw ValidationException::withMessages([
                'credential' => ['Trop de tentatives. Réessayez dans ' . RateLimiter::availableIn($cle) . ' secondes.'],
            ]);
        }

        $user = $connexion->verifier($request->input('role'), $identifiant, $request->input('password'));

        if (!$user) {
            RateLimiter::hit($cle, 60);

            throw ValidationException::withMessages([
                'credential' => ['Identifiant ou mot de passe incorrect.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'credential' => ['Votre compte est désactivé. Contactez l\'administration.'],
            ]);
        }

        if (!$user->hasAnyRole(['administrateur', 'enseignant', 'eleve', 'parent'])) {
            throw ValidationException::withMessages(['credential' => ['Ce compte s\'utilise sur le site web, pas dans l\'application mobile.']]);
        }

        if ($user->etablissementDesactive()) {
            throw ValidationException::withMessages(['credential' => [User::MESSAGE_ETABLISSEMENT_DESACTIVE]]);
        }

        RateLimiter::clear($cle);
        $user->update(['last_login_at' => now()]);

        return response()->json([
            'message' => 'Connexion réussie',
            'user' => new UserResource($user),
            'token' => $user->createToken('mobile-app')->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Mot de passe oublié (application mobile) : envoie le lien de réinitialisation par e-mail.
     * Réponse identique que l'adresse existe ou non, pour ne rien révéler.
     */
    public function motDePasseOublie(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email'], [
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'Adresse e-mail invalide.',
        ]);

        rescue(fn () => \Illuminate\Support\Facades\Password::sendResetLink($request->only('email')), report: true);

        return response()->json([
            'message' => "Si cette adresse est enregistrée, un lien pour choisir un nouveau mot de passe vient d'être envoyé. Sans adresse e-mail, demandez un nouveau mot de passe à votre établissement.",
        ]);
    }

    /**
     * Changer son mot de passe (obligatoire s'il est provisoire).
     */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'password.min' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
            'password.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.',
        ]);

        /** @var \App\Models\User $user */
        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Le mot de passe actuel est incorrect.'],
            ]);
        }

        $user->update(['password' => $request->password, 'must_change_password' => false]);

        // Déconnecter les autres appareils
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->json([
            'message' => 'Mot de passe modifié',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Get authenticated user.
     */
    public function user(): JsonResponse
    {
        return response()->json([
            'user' => new UserResource(Auth::user()),
        ]);
    }

    /**
     * Logout and revoke token.
     */
    public function logout(): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->tokens()->delete();

        return response()->json(['message' => 'Déconnexion réussie']);
    }


}