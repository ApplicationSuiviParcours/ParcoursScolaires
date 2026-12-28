<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GenererMotsDePasseProvisoires extends Command
{
    protected $signature = 'comptes:mots-de-passe-provisoires
                            {--role= : Limiter à un rôle (parent ou enseignant)}';

    protected $description = 'Attribue un mot de passe provisoire aux parents et enseignants qui n\'ont pas encore choisi le leur, et produit la liste à distribuer (les élèves n\'ont pas de mot de passe)';

    public function handle(): int
    {
        // L'élève se connecte avec sa carte, ou son matricule et sa date de naissance : pas de mot de passe
        $roles = ['enseignant', 'parent'];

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
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['administrateur', 'eleve']))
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
        fputcsv($fichier, ['Nom', 'Rôle', 'Identifiant', 'Où se connecter', 'Mot de passe provisoire'], ';', '"', '');

        $sansIdentifiant = 0;

        $comptes->lazyById(100)->each(function (User $user) use ($fichier, &$sansIdentifiant) {
            [$identifiant, $ou] = $user->hasRole('parent')
                ? [$user->parentEleve?->telephone, "Application GEST'PARC Parents"]
                : [$user->email, 'Site, page de connexion des enseignants'];

            if (!$identifiant) {
                $sansIdentifiant++;
                return;
            }

            $motDePasse = $user->attribuerMotDePasseProvisoire();
            fputcsv($fichier, [$user->name, $user->roles->pluck('name')->implode(', '), $identifiant, $ou, $motDePasse], ';', '"', '');
        });

        fclose($fichier);

        $this->info("Liste créée : $chemin");
        $this->warn('Supprimez ce fichier dès que les mots de passe sont distribués.');

        if ($sansIdentifiant) {
            $this->warn("$sansIdentifiant compte(s) ignoré(s) : ni téléphone (parent) ni e-mail (enseignant), donc connexion impossible.");
        }

        return self::SUCCESS;
    }
}
