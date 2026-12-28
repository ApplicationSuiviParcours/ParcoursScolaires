<?php

namespace App\Http\Controllers\Api;

use App\Models\ParentEleve;
use App\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;

use App\Services\CarteScolaireService;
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
    /** Nom des deux applications, pour orienter quelqu'un qui s'est trompé d'application. */
    private const APPLICATIONS = ['eleve' => "GEST'PARC Élèves", 'parent' => "GEST'PARC Parents"];

    /**
     * Connexion aux applications mobiles.
     * - Élève : le QR code de sa carte scolaire seul, ou son matricule et sa date de naissance.
     * - Parent : son numéro de téléphone et son mot de passe.
     * Le personnel (administration, enseignants) se connecte sur le site, pas ici.
     */
    public function login(LoginRequest $request, ConnexionService $connexion, CarteScolaireService $cartes): JsonResponse
    {
        $role = $request->input('role');

        if ($request->filled('carte')) {
            $carte = $cartes->compteDepuisLien((string) $request->input('carte'));
            if (! isset($carte['user'])) {
                throw ValidationException::withMessages(['carte' => [$carte['message']]]);
            }

            return $this->ouvrirSession($carte['user'], $role, 'carte');
        }

        if ($role === 'eleve') {
            $matricule = trim((string) $request->input('matricule', $request->input('credential')));
            // Par matricule, sans l'adresse IP : on ne peut pas essayer toutes les dates depuis plusieurs appareils.
            $cle = 'api-login|eleve|' . Str::lower($matricule);
            $this->limiter($cle, 'matricule', 5, 900);
            $user = $connexion->eleveParMatricule($matricule, (string) $request->input('date_naissance'));
            $this->echec($user, $cle, 'matricule', 'Matricule ou date de naissance incorrect.', 900);
        } else {
            $numero = (string) ParentEleve::normaliserTelephone((string) $request->input('telephone', $request->input('credential')));
            $cle = 'api-login|parent|' . $numero . '|' . $request->ip();
            $this->limiter($cle, 'telephone', 5, 60);
            $user = $connexion->parentParTelephone($numero, (string) $request->input('password'));
            $this->echec($user, $cle, 'telephone', 'Numéro de téléphone ou mot de passe incorrect.', 60);
        }

        RateLimiter::clear($cle);

        return $this->ouvrirSession($user, $role, $role === 'eleve' ? 'matricule' : 'telephone');
    }

    private function limiter(string $cle, string $champ, int $essais, int $duree): void
    {
        if (RateLimiter::tooManyAttempts($cle, $essais)) {
            $minutes = (int) ceil(RateLimiter::availableIn($cle) / 60);
            throw ValidationException::withMessages([$champ => ["Trop de tentatives. Réessayez dans $minutes minute" . ($minutes > 1 ? 's' : '') . '.']]);
        }
    }

    /** @phpstan-assert User $user */
    private function echec(?User $user, string $cle, string $champ, string $message, int $duree): void
    {
        if (! $user) {
            RateLimiter::hit($cle, $duree);
            throw ValidationException::withMessages([$champ => [$message]]);
        }
    }

    private function ouvrirSession(User $user, string $role, string $champ): JsonResponse
    {
        if (! $user->hasRole($role)) {
            $autre = $user->hasRole('eleve') ? 'eleve' : ($user->hasRole('parent') ? 'parent' : null);
            throw ValidationException::withMessages([$champ => [$autre
                ? 'Ce compte s\'utilise dans l\'application ' . self::APPLICATIONS[$autre] . '.'
                : 'Ce compte s\'utilise sur le site web de l\'école, pas dans l\'application.']]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([$champ => ['Votre compte est désactivé. Contactez l\'administration.']]);
        }

        if ($user->etablissementDesactive()) {
            throw ValidationException::withMessages([$champ => [User::MESSAGE_ETABLISSEMENT_DESACTIVE]]);
        }

        $user->update(['last_login_at' => now()]);

        return response()->json([
            'message' => 'Connexion réussie',
            'user' => new UserResource($user),
            'token' => $user->createToken('mobile-' . $role)->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Carte scolaire scannée dans l'application : dit à qui elle appartient, avant la saisie du mot de passe.
     * Rien de plus que ce qui est imprimé sur la carte.
     */
    public function identifierCarte(Request $request, CarteScolaireService $cartes): JsonResponse
    {
        $request->validate(['carte' => ['required', 'string', 'max:500']], ['carte.required' => 'Scannez le QR code de la carte.']);
        $resultat = $cartes->compteDepuisLien((string) $request->input('carte'));

        if (!isset($resultat['user'])) {
            throw ValidationException::withMessages(['carte' => [$resultat['message']]]);
        }

        return response()->json([
            'eleve' => [
                'prenom' => $resultat['eleve']->prenom,
                'nom' => Str::upper((string) $resultat['eleve']->nom),
                'classe' => $resultat['classe'],
            ],
            'ecole' => $resultat['ecole']?->nom,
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