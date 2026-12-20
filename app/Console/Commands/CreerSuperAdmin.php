<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreerSuperAdmin extends Command
{
    protected $signature = 'plateforme:super-admin {email? : E-mail de connexion} {--nom= : Nom affiché}';

    protected $description = 'Crée le compte qui gère les établissements de la plateforme';

    public function handle(): int
    {
        $donnees = [
            'email' => trim((string) ($this->argument('email') ?? $this->ask('E-mail du super administrateur'))),
            'nom' => trim((string) ($this->option('nom') ?? $this->ask('Nom affiché', 'Super administrateur'))),
        ];

        $validation = Validator::make($donnees, [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'nom' => ['required', 'string', 'max:255'],
        ], ['email.unique' => 'Cet e-mail est déjà utilisé par un autre compte.']);

        if ($validation->fails()) {
            foreach ($validation->errors()->all() as $erreur) {
                $this->error($erreur);
            }

            return self::FAILURE;
        }

        $motDePasse = DB::transaction(function () use ($donnees) {
            $user = new User(['name' => $donnees['nom'], 'email' => $donnees['email'], 'is_active' => true, 'role' => 'super_admin', 'email_verified_at' => now()]);
            $user->password = User::genererMotDePasseProvisoire();
            $user->save();

            // S'il n'existe qu'une école, un nouveau compte lui est rattaché d'office : pas celui-ci.
            $user->forceFill(['etablissement_id' => null])->save();
            $user->assignRole('super_admin');
            app(\App\Services\Journal::class)->roles($user, [], ['super_admin']);

            return $user->attribuerMotDePasseProvisoire();
        });

        $this->info('Compte créé. Connexion par l\'espace administrateur : ' . route('login.admin'));
        $this->line("E-mail : {$donnees['email']}");
        $this->line("Mot de passe provisoire : $motDePasse");
        $this->warn('Il ne sera plus affiché. Il devra être changé à la première connexion.');

        return self::SUCCESS;
    }
}
