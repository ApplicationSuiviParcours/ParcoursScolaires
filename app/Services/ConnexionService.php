<?php

namespace App\Services;

use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class ConnexionService
{
    /** Ces profils n'ont pas de matricule : ils passent par l'espace réservé, avec leur e-mail. */
    private const ROLES_PAR_EMAIL = ['administrateur', 'super_admin', 'comptable'];

    /**
     * Retourne l'utilisateur si l'identifiant ET le mot de passe sont corrects, sinon null.
     * Identifiant : email pour un administrateur, et pour un enseignant sur le site (role « enseignant ») ;
     * matricule pour les autres profils (application mobile).
     */
    public function verifier(?string $role, string $identifiant, string $motDePasse): ?User
    {
        $user = match ($role) {
            'administrateur' => $this->parEmail($identifiant, self::ROLES_PAR_EMAIL),
            'enseignant' => $this->parEmail($identifiant, ['enseignant']),
            default => $this->parMatricule($identifiant),
        };

        if (!$user || !Hash::check($motDePasse, $user->password)) {
            return null;
        }

        return $user;
    }

    private function parEmail(string $email, array $roles): ?User
    {
        return User::query()->where('email', $email)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
            ->first();
    }

    private function parMatricule(string $matricule): ?User
    {
        foreach ([Eleve::class, Enseignant::class, ParentEleve::class] as $profil) {
            $user = $profil::query()
                ->where('matricule', $matricule)
                ->whereNotNull('user_id')
                ->with('user')
                ->first()?->user;

            if ($user) {
                return $user;
            }
        }

        return null;
    }
}
