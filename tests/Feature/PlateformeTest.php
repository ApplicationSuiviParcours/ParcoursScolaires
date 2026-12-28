<?php

namespace Tests\Feature;

use App\Models\Classe;
use App\Models\AnneeScolaire;
use App\Models\Etablissement;
use App\Models\User;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlateformeTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $admin;
    private Etablissement $principal;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->principal = Etablissement::query()->sole();
        $this->admin = $this->compte('administrateur', $this->principal);
        $this->super = User::factory()->create();
        $this->super->forceFill(['etablissement_id' => null])->save();
        $this->super->assignRole('super_admin');
    }

    private function compte(string $role, Etablissement $etablissement): User
    {
        return app(EtablissementCourant::class)->pour($etablissement, function () use ($role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            return $user->fresh();
        });
    }

    private function nouvelleEcole(string $prefixe = 'CSM'): Etablissement
    {
        return Etablissement::create(['nom' => "École $prefixe", 'prefixe_matricule' => $prefixe]);
    }

    public function test_commande_cree_un_super_admin_sans_ecole(): void
    {
        $this->assertSame(0, Artisan::call('plateforme:super-admin', ['email' => 'chef@plateforme.test', '--nom' => 'Chef']));
        preg_match('/provisoire : (\S+)/', Artisan::output(), $m);

        $user = User::where('email', 'chef@plateforme.test')->sole();
        $this->assertNull($user->etablissement_id);
        $this->assertTrue($user->estSuperAdmin());
        $this->assertTrue($user->must_change_password);

        $this->assertSame(1, Artisan::call('plateforme:super-admin', ['email' => 'chef@plateforme.test', '--nom' => 'x']));

        $this->post('/login', ['role' => 'administrateur', 'credential' => 'chef@plateforme.test', 'password' => $m[1]])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect(route('profile.password'));
        $this->get(route('profile.password'))->assertOk();
    }

    public function test_espace_reserve_au_super_admin(): void
    {
        $url = '/plateforme/etablissements';
        $this->get($url)->assertRedirect('/admin/login');

        foreach (['eleve', 'parent'] as $role) {
            $this->actingAs($this->compte($role, $this->principal))->get($url)->assertRedirect(route('application-mobile'));
        }

        foreach (['administrateur', 'enseignant', 'comptable'] as $role) {
            $this->actingAs($this->compte($role, $this->principal));
            $this->get($url)->assertForbidden();
            $this->post($url, ['nom' => 'x', 'type' => 'lycee', 'prefixe_matricule' => 'XX'])->assertForbidden();
            $this->patch("$url/{$this->principal->id}/basculer")->assertForbidden();
            $this->post("$url/{$this->principal->id}/comptes", ['name' => 'x', 'email' => 'x@x.test', 'role' => 'administrateur'])->assertForbidden();
        }

        // Le rôle, sans être hors école, n'ouvre rien
        $this->admin->assignRole('super_admin');
        $this->actingAs($this->admin)->get($url)->assertForbidden();

        $this->actingAs($this->super)->get('/dashboard')->assertRedirect(route('plateforme.tableau'));
        $this->get($url)->assertOk()->assertSee($this->principal->nom);
        $this->get('/admin/eleves')->assertForbidden();
    }

    public function test_creer_et_modifier_un_etablissement(): void
    {
        $this->actingAs($this->super)->get('/plateforme/etablissements/create')->assertOk();
        $donnees = ['nom' => 'Collège Saint-Michel', 'type' => 'college', 'ville' => 'Brazzaville', 'prefixe_matricule' => 'csm'];
        $this->post('/plateforme/etablissements', $donnees)->assertSessionHasNoErrors();

        $ecole = Etablissement::where('prefixe_matricule', 'CSM')->sole();
        $this->assertTrue($ecole->actif);
        $this->get(route('plateforme.etablissements.show', $ecole))->assertOk()->assertSee('Aucun compte');
        $this->get(route('plateforme.etablissements.edit', $ecole))->assertOk();

        $this->post('/plateforme/etablissements', $donnees)->assertSessionHasErrors('prefixe_matricule');
        foreach (['C', 'É1', 'A B', 'ABCDEFGHIJK'] as $prefixe) {
            $this->post('/plateforme/etablissements', ['prefixe_matricule' => $prefixe] + $donnees)->assertSessionHasErrors('prefixe_matricule');
        }

        $this->put(route('plateforme.etablissements.update', $ecole), ['ville' => 'Pointe-Noire'] + $donnees)->assertSessionHasNoErrors();
        $this->assertSame('Pointe-Noire', $ecole->fresh()->ville);
    }

    public function test_comptes_administrateur_et_comptable(): void
    {
        $ecole = $this->nouvelleEcole();

        foreach (['administrateur', 'comptable'] as $role) {
            $this->actingAs($this->super)->post(route('plateforme.comptes.store', $ecole), ['name' => "Jean $role", 'email' => "$role@csm.test", 'role' => $role])->assertSessionHasNoErrors();
            $acces = session('mots_de_passe')[0];

            $user = User::where('email', "$role@csm.test")->sole();
            $this->assertSame($ecole->id, $user->etablissement_id);
            $this->assertTrue($user->hasRole($role));

            $this->get(route('plateforme.etablissements.show', $ecole))->assertOk()->assertSee($acces['mot_de_passe']);
            $this->post('/logout');
            $this->post('/login', ['role' => 'administrateur', 'credential' => $user->email, 'password' => $acces['mot_de_passe']])->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }

        $comptable = User::where('email', 'comptable@csm.test')->sole();
        $comptable->update(['must_change_password' => false]);
        $this->actingAs($comptable)->get('/dashboard')->assertRedirect(route('finances.tableau'));
        $this->get('/admin/eleves')->assertForbidden();

        $this->actingAs($this->super);
        foreach (['super_admin', 'eleve'] as $role) {
            $this->post(route('plateforme.comptes.store', $ecole), ['name' => 'x', 'email' => 'y@y.test', 'role' => $role])->assertSessionHasErrorsIn('compte', 'role');
        }
        $this->post(route('plateforme.comptes.store', $ecole), ['name' => 'x', 'email' => $this->admin->email, 'role' => 'comptable'])->assertSessionHasErrorsIn('compte', 'email');
    }

    public function test_gestion_des_comptes_limitee_a_la_bonne_ecole_et_aux_bons_roles(): void
    {
        $ecole = $this->nouvelleEcole();
        $eleve = $this->compte('eleve', $this->principal);
        $this->actingAs($this->super);

        $this->post(route('plateforme.comptes.mot-de-passe', [$ecole, $this->admin]))->assertNotFound();
        $this->post(route('plateforme.comptes.mot-de-passe', [$this->principal, $eleve]))->assertNotFound();
        $this->patch(route('plateforme.comptes.basculer', [$this->principal, $eleve]))->assertNotFound();

        $ancien = $this->admin->password;
        $this->post(route('plateforme.comptes.mot-de-passe', [$this->principal, $this->admin]))->assertSessionHas('mots_de_passe');
        $this->assertNotSame($ancien, $this->admin->fresh()->password);

        // Un compte désactivé perd l'accès même s'il est déjà connecté
        $this->patch(route('plateforme.comptes.basculer', [$this->principal, $this->admin]));
        $this->actingAs($this->admin->fresh())->get('/admin/eleves')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_un_administrateur_d_ecole_ne_peut_pas_creer_de_super_admin(): void
    {
        $role = Role::findByName('super_admin');
        $this->actingAs($this->admin);

        $this->get('/admin/users/create')->assertOk()->assertDontSee('Super_admin')->assertSee('Comptable');
        $this->post('/admin/users', ['name' => 'Pirate X', 'email' => 'pirate@x.test', 'roles' => [$role->id]]);
        $this->put("/admin/users/{$this->admin->id}", ['name' => 'A B', 'email' => $this->admin->email, 'roles' => [$role->id]])->assertSessionHasErrors('roles.0');
        $this->postJson('/api/admin/users', ['name' => 'P', 'email' => 'p@x.test', 'role' => 'super_admin', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1'])->assertStatus(422);
        $this->putJson("/api/admin/users/{$this->admin->id}", ['role' => 'super_admin'])->assertStatus(422);

        $this->assertSame(1, $role->users()->withoutGlobalScopes()->count());
        $this->assertDatabaseMissing('users', ['email' => 'pirate@x.test']);
    }

    public function test_tableau_de_bord_sans_chiffre_invente(): void
    {
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->assertDontSee('92%')->assertDontSee('87%')->assertDontSee('au-dessus de la moyenne');

        app(EtablissementCourant::class)->pour($this->principal, fn () => AnneeScolaire::create(['nom' => 'A', 'date_debut' => '2026-10-01', 'date_fin' => '2027-06-30', 'active' => true]));
        $this->get('/admin/dashboard')->assertOk()->assertSee('Aucune absence ce mois')->assertSee('Pas encore de notes cette année');
    }

    public function test_desactiver_puis_reactiver(): void
    {
        $this->actingAs($this->super)->patch(route('plateforme.etablissements.basculer', $this->principal));
        $this->assertFalse($this->principal->fresh()->actif);

        $this->actingAs($this->admin->fresh())->get('/admin/eleves')->assertRedirect('/admin/login');

        $this->actingAs($this->super)->patch(route('plateforme.etablissements.basculer', $this->principal));
        $this->actingAs($this->admin->fresh())->get('/admin/eleves')->assertOk();
    }

    public function test_suppression_seulement_si_vide(): void
    {
        $vide = $this->nouvelleEcole('VID');
        $compte = $this->compte('administrateur', $vide);
        app(EtablissementCourant::class)->pour($this->principal, function () {
            $annee = AnneeScolaire::create(['nom' => 'A', 'date_debut' => '2026-10-01', 'date_fin' => '2027-06-30', 'active' => true]);
            Classe::create(['nom' => 'C', 'niveau' => 'CE1', 'capacite' => 10, 'annee_scolaire_id' => $annee->id]);
        });

        $this->actingAs($this->super)->delete(route('plateforme.etablissements.destroy', $this->principal))->assertSessionHas('error');
        $this->assertDatabaseHas('etablissements', ['id' => $this->principal->id]);

        $this->delete(route('plateforme.etablissements.destroy', $vide))->assertSessionHas('success');
        $this->assertDatabaseMissing('etablissements', ['id' => $vide->id]);
        $this->assertDatabaseMissing('users', ['id' => $compte->id]);
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_dernier_administrateur_de_chaque_ecole_protege(): void
    {
        $this->compte('administrateur', $this->nouvelleEcole());

        $second = $this->compte('administrateur', $this->principal);
        $this->assertTrue($second->delete());

        foreach ([$this->admin, $this->super] as $dernier) {
            try {
                $dernier->fresh()->delete();
                $this->fail('Le dernier compte aurait dû être protégé.');
            } catch (\Exception $e) {
                $this->assertStringContainsString('dernier administrateur', $e->getMessage());
            }
            $this->assertTrue($dernier->fresh()->roles()->exists());
        }
    }

    public function test_application_mobile_refuse_les_comptes_sans_espace_mobile(): void
    {
        $this->postJson('/api/login', ['role' => 'administrateur', 'credential' => $this->super->email, 'password' => 'password'])->assertStatus(422);
        // L'administration aussi passe par le site : les applications sont pour les élèves et les parents
        $this->postJson('/api/login', ['role' => 'administrateur', 'credential' => $this->admin->email, 'password' => 'password'])->assertJsonValidationErrors('role');
    }

    public function test_tableau_de_bord_de_la_plateforme(): void
    {
        $this->travelTo('2027-01-13 10:00:00');
        $autre = $this->nouvelleEcole();
        \App\Models\DemandeDemo::create(['nom' => 'X', 'ecole' => 'Lycée exemple fictif', 'pays' => 'Gabon', 'telephone' => '1', 'email' => 'demo@exemple.test']);
        app(EtablissementCourant::class)->pour($this->principal, fn () => AnneeScolaire::create(['nom' => '2025-2026', 'date_debut' => '2025-09-01', 'date_fin' => '2026-06-30', 'active' => true]));

        $this->actingAs($this->super)->get(route('plateforme.tableau'))->assertOk()
            ->assertSee('Écoles actives')->assertSee('Abonnements')->assertSee('Sans abonnement')
            ->assertSee('Année 2025-2026 terminée le 30/06/2026')
            ->assertSee($autre->nom)->assertSee('Aucune année scolaire active')
            ->assertSee('Lycée exemple fictif')->assertSee('1 à traiter')
            ->assertSee('Revenus des abonnements')->assertSee('Année à créer');

        $this->actingAs($this->admin)->get(route('plateforme.tableau'))->assertForbidden();
    }
}
