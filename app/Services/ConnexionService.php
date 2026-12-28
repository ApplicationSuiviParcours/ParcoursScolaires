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

    /**
     * Application des élèves : le matricule et la date de naissance, sans mot de passe.
     * La date n'est pas imprimée sur la carte, donc le matricule seul ne suffit pas.
     */
    public function eleveParMatricule(string $matricule, string $dateNaissance): ?User
    {
        $eleve = Eleve::query()->where('matricule', $matricule)->whereNotNull('user_id')->with('user')->first();

        if (! $eleve?->date_naissance || $eleve->date_naissance->format('Y-m-d') !== $dateNaissance) {
            return null;
        }

        return $eleve->user;
    }

    /**
     * Application des parents : le numéro de téléphone (avec ou sans indicatif) et le mot de passe.
     * Deux fiches peuvent porter le même numéro : seule celle dont le mot de passe correspond ouvre une session.
     */
    public function parentParTelephone(string $telephone, string $motDePasse): ?User
    {
        $numero = ParentEleve::normaliserTelephone($telephone);

        if (! $numero || strlen($numero) < 8) {
            return null;
        }

        return ParentEleve::query()->with('user')->whereNotNull('user_id')
            ->where('telephone_normalise', 'like', '%' . substr($numero, -8))
            ->get()
            ->filter(fn (ParentEleve $p) => ParentEleve::memeTelephone($p->telephone_normalise, $numero))
            ->pluck('user')->filter()->unique('id')
            ->first(fn (User $user) => Hash::check($motDePasse, $user->password));
    }
}
