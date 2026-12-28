<?php

namespace Tests\Feature;

use App\Models\{Eleve, Enseignant, User};
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Élèves et parents : application mobile. Personnel : site web. */
class EspaceMobileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    private function compte(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['is_active' => true, 'must_change_password' => false])->save();
        $user->assignRole($role);

        return $user;
    }

    private function identite(string $m): array
    {
        return ['nom' => "Nom$m", 'prenom' => 'P', 'genre' => 'm', 'date_naissance' => '2014-01-01', 'lieu_naissance' => 'X', 'adresse' => 'Y', 'telephone' => '1', 'statut' => true];
    }

    public function test_chaque_espace_a_son_adresse_de_connexion(): void
    {
        // /login mène à l'espace enseignant ; l'administration n'est annoncée nulle part
        $this->get('/login')->assertRedirect(route('login.enseignant'));
        $this->get('/enseignant/login')->assertOk()->assertSee('name="role" value="enseignant"', false)->assertDontSee(route('login.admin'));
        $this->get('/admin/login')->assertOk()->assertSee('name="role" value="administrateur"', false)->assertDontSee(route('login.enseignant'));
        $this->get('/')->assertOk()->assertDontSee(route('login.admin'));

        // Session expirée : retour sur la bonne page de connexion
        $this->get('/admin/eleves')->assertRedirect(route('login.admin'));
        $this->get('/finances')->assertRedirect(route('login.admin'));
        $this->get('/enseignant/dashboard')->assertRedirect(route('login.enseignant'));

        // Déjà connecté : pas de formulaire, retour au tableau de bord
        $this->actingAs($this->compte('enseignant', 'deja@ecole.test'));
        $this->get('/enseignant/login')->assertRedirect('/dashboard');
        $this->get('/admin/login')->assertRedirect('/dashboard');
    }

    public function test_l_enseignant_garde_le_site_et_l_eleve_va_sur_l_application(): void
    {
        $prof = $this->compte('enseignant', 'prof@ecole.test');
        Enseignant::create($this->identite('E') + ['matricule' => 'ENS-1', 'email' => $prof->email, 'specialite' => 'x', 'user_id' => $prof->id]);
        $eleve = $this->compte('eleve', 'eleve@ecole.test');
        Eleve::create($this->identite('A') + ['matricule' => 'ELV-1', 'date_inscription' => '2026-10-01', 'user_id' => $eleve->id]);

        // Sur le site : adresse e-mail seulement ; le matricule est refusé
        $this->post('/login', ['credential' => 'ENS-1', 'password' => 'password', 'role' => 'user'])->assertSessionHasErrors('credential');
        $this->assertGuest();
        $this->post('/login', ['credential' => 'ENS-1', 'password' => 'password', 'role' => 'enseignant'])->assertSessionHasErrors('credential');
        $this->assertGuest();
        $this->post('/login', ['credential' => 'eleve@ecole.test', 'password' => 'password', 'role' => 'enseignant'])->assertSessionHasErrors('credential');
        $this->assertGuest();
        $this->post('/login', ['credential' => 'prof@ecole.test', 'password' => 'password', 'role' => 'enseignant'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($prof);
        $this->get('/dashboard')->assertRedirect(route('enseignant.dashboard'));
        $this->post('/logout');

        $this->post('/login', ['credential' => 'ELV-1', 'password' => 'password', 'role' => 'user'])->assertSessionHasErrors('credential');
        $this->assertGuest();
        $naissance = \App\Models\Eleve::where('matricule', 'ELV-1')->value('date_naissance')->format('Y-m-d');
        $this->postJson('/api/login', ['role' => 'eleve', 'matricule' => 'ELV-1', 'date_naissance' => $naissance])->assertOk()->assertJsonStructure(['token']);
        // L'enseignant n'a plus d'espace dans les applications : le site seulement
        $this->postJson('/api/login', ['role' => 'enseignant', 'credential' => 'ENS-1', 'password' => 'password'])->assertJsonValidationErrors('role');
    }

    public function test_mot_de_passe_oublie_depuis_l_application(): void
    {
        Notification::fake();
        $parent = $this->compte('parent', 'maman@famille.test');

        $connu = $this->postJson('/api/mot-de-passe-oublie', ['email' => 'maman@famille.test'])->assertOk()->json('message');
        $inconnu = $this->postJson('/api/mot-de-passe-oublie', ['email' => 'personne@famille.test'])->assertOk()->json('message');
        $this->assertSame($connu, $inconnu); // ne révèle pas si l'adresse existe
        Notification::assertSentTo($parent, ResetPassword::class);
        $this->postJson('/api/mot-de-passe-oublie', ['email' => 'pas-une-adresse'])->assertUnprocessable();
    }

    public function test_les_notifications_des_familles_ouvrent_l_ecran_de_l_application(): void
    {
        $annee = \App\Models\AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
        $classe = \App\Models\Classe::create(['nom' => '6e A', 'niveau' => '6e', 'capacite' => 30, 'annee_scolaire_id' => $annee->id]);
        $eleve = Eleve::create($this->identite('A') + ['matricule' => 'ELV-1', 'date_inscription' => '2026-10-01']);
        $compte = $this->compte('parent', 'maman@famille.test');
        $parent = \App\Models\ParentEleve::create(['user_id' => $compte->id, 'email' => $compte->email] + $this->identite('P'));
        $eleve->parents()->attach($parent->id, ['lien_parental' => 'Mère']);
        $bulletin = \App\Models\Bulletin::create(['eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $annee->id, 'periode' => 'Trimestre 1', 'moyenne_generale' => 12, 'date_bulletin' => '2026-12-18', 'status' => 'publie']);

        app(\App\Services\NotificationService::class)->notifierParentsDeBulletin($bulletin);

        // Chemin d'un écran de l'application, et non plus une page du site
        $this->assertSame("/parent/enfant/{$eleve->id}/bulletins", \App\Models\Notification::query()->where('user_id', $compte->id)->sole()->link);
    }
}
