<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GenererMotsDePasseProvisoires extends Command
{
    protected $signature = 'comptes:mots-de-passe-provisoires
                            {--role= : Limiter à un rôle (eleve, enseignant ou parent)}';

    protected $description = 'Attribue un mot de passe provisoire aux comptes qui n\'ont pas encore choisi le leur, et produit la liste à distribuer';

    public function handle(): int
    {
        $roles = ['eleve', 'enseignant', 'parent'];

        if ($role = $this->option('role')) {
            if (!in_array($role, $roles, true)) {
                $this->error('Rôle inconnu. Valeurs possibles : ' . implode(', ', $roles));
                return self::FAILURE;
            }
            $roles = [$role];
        }

        $comptes = User::query()
            ->where('must_change_password', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'administrateur'))
            ->with(['eleve', 'enseignant', 'parentEleve', 'roles']);

        $total = $comptes->count();

        if ($total === 0) {
            $this->info('Aucun compte concerné.');
            return self::SUCCESS;
        }

        $this->warn("$total compte(s) vont recevoir un nouveau mot de passe. Les mots de passe provisoires déjà distribués ne fonctionneront plus.");

        if (!$this->confirm('Continuer ?')) {
            return self::SUCCESS;
        }

        $chemin = storage_path('app/mots-de-passe-' . now()->format('Y-m-d-His') . '.csv');
        touch($chemin);
        chmod($chemin, 0600);
        $fichier = fopen($chemin, 'w');
        fwrite($fichier, "\xEF\xBB\xBF");
        fputcsv($fichier, ['Nom', 'Rôle', 'Matricule', 'Mot de passe provisoire'], ';', '"', '');

        $sansMatricule = 0;

        $comptes->lazyById(100)->each(function (User $user) use ($fichier, &$sansMatricule) {
            $matricule = $user->matriculeDeConnexion();

            if (!$matricule) {
                $sansMatricule++;
                return;
            }

            $motDePasse = $user->attribuerMotDePasseProvisoire();
            fputcsv($fichier, [$user->name, $user->roles->pluck('name')->implode(', '), $matricule, $motDePasse], ';', '"', '');
        });

        fclose($fichier);

        $this->info("Liste créée : $chemin");
        $this->warn('Supprimez ce fichier dès que les mots de passe sont distribués.');

        if ($sansMatricule) {
            $this->warn("$sansMatricule compte(s) ignoré(s) : aucun matricule, donc connexion impossible.");
        }

        return self::SUCCESS;
    }
}
