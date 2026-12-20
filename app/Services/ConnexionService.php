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
     * Identifiant : email pour un administrateur, matricule pour les autres profils.
     */
    public function verifier(?string $role, string $identifiant, string $motDePasse): ?User
    {
        $user = $role === 'administrateur'
            ? User::query()->where('email', $identifiant)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', self::ROLES_PAR_EMAIL))
                ->first()
            : $this->parMatricule($identifiant);

        if (!$user || !Hash::check($motDePasse, $user->password)) {
            return null;
        }

        return $user;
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
