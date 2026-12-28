<?php

namespace Tests\Feature;

use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecuriteEtBulletinsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $parent;
    private User $autreParent;
    private Eleve $eleve;
    private AnneeScolaire $annee;
    private Classe $classe;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->admin = $this->compte('administrateur');
        $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-10-01', 'date_fin' => '2027-06-30', 'active' => true]);
        $this->classe = Classe::create(['nom' => '6ème A', 'niveau' => '6ème', 'capacite' => 40, 'annee_scolaire_id' => $this->annee->id]);

        $this->eleve = Eleve::create([
            'user_id' => $this->compte('eleve')->id, 'matricule' => '2026A0001', 'nom' => 'Alpha', 'prenom' => 'Béa',
            'date_naissance' => '2012-01-01', 'lieu_naissance' => 'x', 'genre' => 'f', 'adresse' => 'x',
            'date_inscription' => '2026-10-01', 'statut' => true,
        ]);
        Inscription::create(['eleve_id' => $this->eleve->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id, 'date_inscription' => '2026-10-01', 'statut' => 'inscrit']);

        $this->parent = $this->compteParent('+242 06 906 08 93');
        $this->eleve->parents()->attach(ParentEleve::where('user_id', $this->parent->id)->value('id'), ['lien_parental' => 'Parent']);
        $this->autreParent = $this->compteParent('06 111 22 33');
    }

    private function compte(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => true])->save();
        $user->assignRole($role);

        return $user;
    }

    private function compteParent(string $telephone): User
    {
        $user = $this->compte('parent');
        ParentEleve::create(['user_id' => $user->id, 'nom' => 'Zed', 'prenom' => 'Zoé', 'genre' => 'f', 'telephone' => $telephone, 'adresse' => 'x', 'email' => $user->email, 'statut' => true]);

        return $user;
    }

    private function noter(string $matiere, int $coefMatiere, float $note, float $bareme = 20, int $coefEvaluation = 1, ?int $coefClasse = null): void
    {
        $m = Matiere::firstOrCreate(['code' => $matiere], ['nom' => $matiere, 'coefficient' => $coefMatiere]);
        if ($coefClasse) {
            DB::table('classe_matieres')->insert(['classe_id' => $this->classe->id, 'matiere_id' => $m->id, 'coefficient' => $coefClasse]);
        }
        $evaluation = DB::table('evaluations')->insertGetId([
            'classe_id' => $this->classe->id, 'matiere_id' => $m->id, 'annee_scolaire_id' => $this->annee->id, 'type' => 'devoir',
            'nom' => 'Devoir', 'date_evaluation' => '2026-11-01', 'bareme' => $bareme, 'periode' => 'Trimestre 1', 'coefficient' => $coefEvaluation,
        ]);
        DB::table('notes')->insert(['eleve_id' => $this->eleve->id, 'evaluation_id' => $evaluation, 'note' => $note]);
    }

    private function generer(): Bulletin
    {
        $this->actingAs($this->admin)->post('/admin/bulletins/generate', [
            'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id,
            'periode' => 'Trimestre 1', 'date_bulletin' => '2026-12-18',
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        return Bulletin::withoutGlobalScopes()->sole();
    }

    // ---------- Connexion ----------

    private const ELEVE = ['role' => 'eleve', 'matricule' => '2026A0001', 'date_naissance' => '2012-01-01'];

    public function test_le_matricule_seul_ne_suffit_plus(): void
    {
        $this->post('/login', ['credential' => '2026A0001', 'role' => 'user'])->assertSessionHasErrors('password');
        $this->post('/login', ['credential' => '2026A0001', 'password' => 'faux'])->assertSessionHasErrors('credential');
        $this->assertGuest();

        $this->postJson('/api/login', ['role' => 'eleve', 'matricule' => '2026A0001'])->assertStatus(422);
        $this->postJson('/api/login', ['role' => 'eleve', 'matricule' => '2026A0001', 'date_naissance' => '2012-01-02'])->assertStatus(422);
        $this->postJson('/api/login', ['credential' => '2026A0001', 'password' => 'password'])->assertJsonValidationErrors('role');
    }

    public function test_connexion_de_l_eleve_avec_sa_date_de_naissance(): void
    {
        $this->postJson('/api/login', self::ELEVE)->assertOk()->assertJsonStructure(['token']);

        // Sur le site, l'élève est renvoyé vers l'application mobile
        $this->post('/login', ['credential' => '2026A0001', 'password' => 'password'])
            ->assertSessionHasErrors(['credential' => \App\Http\Middleware\ReserverWebAuPersonnel::MESSAGE]);
        $this->assertGuest();
    }

    public function test_connexion_du_parent_par_telephone(): void
    {
        // Le numéro, écrit avec ou sans indicatif, espaces ou « 00 »
        foreach (['069060893', '+242069060893', '00242 06 906 08 93', '06-906-08-93'] as $numero) {
            $this->postJson('/api/login', ['role' => 'parent', 'telephone' => $numero, 'password' => 'password'])
                ->assertOk()->assertJsonPath('user.id', $this->parent->id);
        }
        $this->postJson('/api/login', ['role' => 'parent', 'telephone' => '069060893', 'password' => 'faux'])->assertJsonValidationErrors('telephone');
        $this->postJson('/api/login', ['role' => 'parent', 'telephone' => '0893', 'password' => 'password'])->assertJsonValidationErrors('telephone');
        $this->postJson('/api/login', ['role' => 'parent', 'telephone' => ParentEleve::where('user_id', $this->parent->id)->value('matricule'), 'password' => 'password'])->assertStatus(422);

        // Deux fiches avec le même numéro (un couple) : le mot de passe désigne le bon compte
        $conjoint = $this->compteParent('069060893');
        $conjoint->update(['password' => 'AutreSecret9']);
        $this->postJson('/api/login', ['role' => 'parent', 'telephone' => '069060893', 'password' => 'AutreSecret9'])->assertOk()->assertJsonPath('user.id', $conjoint->id);
        $this->postJson('/api/login', ['role' => 'parent', 'telephone' => '069060893', 'password' => 'password'])->assertOk()->assertJsonPath('user.id', $this->parent->id);
    }

    public function test_un_nom_accentue_ne_bloque_pas_la_connexion(): void
    {
        $this->eleve->user->update(['name' => 'Élodie Émile']);

        $this->postJson('/api/login', self::ELEVE)->assertOk()->assertJsonPath('user.initials', 'ÉÉ');
    }

    public function test_blocage_apres_cinq_echecs(): void
    {
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/login', ['role' => 'parent', 'telephone' => '069060893', 'password' => 'faux']);
            $this->post('/login', ['credential' => '2026A0001', 'password' => 'faux']);
        }

        $this->postJson('/api/login', ['role' => 'parent', 'telephone' => '069060893', 'password' => 'password'])->assertStatus(422);
        $this->post('/login', ['credential' => '2026A0001', 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_mot_de_passe_provisoire_a_changer_sur_le_web(): void
    {
        // Le site sert au personnel : un administrateur avec un mot de passe provisoire
        $user = $this->admin;
        $provisoire = $user->attribuerMotDePasseProvisoire();

        $this->post('/login', ['credential' => $user->email, 'password' => $provisoire, 'role' => 'administrateur']);
        $this->get('/admin/dashboard')->assertRedirect('/profile/password');
        $this->get('/profile/password')->assertOk()->assertSee('provisoire');

        $this->put('/profile/password', ['current_password' => $provisoire, 'new_password' => 'MonSecret9', 'new_password_confirmation' => 'MonSecret9'])
            ->assertSessionHasNoErrors();
        $this->get('/admin/dashboard')->assertOk();
        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_mot_de_passe_provisoire_a_changer_sur_l_api(): void
    {
        $provisoire = $this->parent->attribuerMotDePasseProvisoire();
        $token = $this->postJson('/api/login', ['role' => 'parent', 'telephone' => '069060893', 'password' => $provisoire])
            ->assertJsonPath('user.must_change_password', true)->json('token');

        $this->withToken($token)->getJson('/api/parent/dashboard')->assertStatus(403)->assertJsonPath('code', 'password_change_required');
        $this->withToken($token)->postJson('/api/change-password', ['current_password' => $provisoire, 'password' => 'MonSecret9', 'password_confirmation' => 'MonSecret9'])
            ->assertOk()->assertJsonPath('user.must_change_password', false);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/parent/dashboard')->assertOk();

        // L'élève n'a pas de mot de passe à changer, même si son compte en porte un provisoire
        $this->eleve->user->forceFill(['must_change_password' => true])->save();
        $jeton = $this->postJson('/api/login', self::ELEVE)->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($jeton)->getJson('/api/eleve/dashboard')->assertOk();
    }

    public function test_l_admin_genere_un_mot_de_passe_affiche_une_fois(): void
    {
        $user = $this->parent;
        $this->actingAs($this->admin)->from("/admin/users/{$user->id}")->post("/admin/users/{$user->id}/reset-password");
        $acces = session('mots_de_passe')[0];

        $this->assertSame('+242 06 906 08 93', $acces['identifiant']);
        $this->get("/admin/users/{$user->id}")->assertOk()->assertSee($acces['mot_de_passe'])->assertSee("GEST'PARC Parents");
        $this->get("/admin/users/{$user->id}")->assertDontSee($acces['mot_de_passe']);
        $this->assertTrue($user->fresh()->must_change_password);

        // Pour un élève : pas de mot de passe à transmettre, seulement comment se connecter
        $eleve = $this->eleve->user;
        $this->from("/admin/users/{$eleve->id}")->post("/admin/users/{$eleve->id}/reset-password");
        $acces = session('mots_de_passe')[0];
        $this->assertNull($acces['mot_de_passe']);
        $this->get("/admin/users/{$eleve->id}")->assertSee('2026A0001')->assertSee('date de naissance');
    }

    public function test_commande_de_distribution(): void
    {
        $this->eleve->user->attribuerMotDePasseProvisoire();
        $this->parent->attribuerMotDePasseProvisoire();
        $avant = glob(storage_path('app/mots-de-passe-*.csv'));
        $this->artisan('comptes:mots-de-passe-provisoires')->expectsConfirmation('Continuer ?', 'yes')->assertSuccessful();

        $fichier = collect(glob(storage_path('app/mots-de-passe-*.csv')))->diff($avant)->sole();
        $lignes = file($fichier, FILE_IGNORE_NEW_LINES);
        unlink($fichier);

        $this->assertCount(2, $lignes); // en-tête + le parent ; l'élève n'a pas de mot de passe
        $ligne = str_getcsv($lignes[1], ';', '"', '');
        $this->assertSame('+242 06 906 08 93', $ligne[2]);
        $this->postJson('/api/login', ['role' => 'parent', 'telephone' => $ligne[2], 'password' => $ligne[4]])->assertOk();
    }

    // ---------- Accès ----------

    public function test_pas_d_inscription_publique_ni_de_recherche_anonyme(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['role' => 'enseignant'])->assertNotFound();
        $this->postJson('/api/register')->assertNotFound();
        $this->get('/search/live?q=A')->assertRedirect('/enseignant/login');
        $this->actingAs($this->parent)->get('/search/live?q=A')->assertRedirect(route('application-mobile'));
        $this->actingAs($this->admin)->get('/search?q=Alpha')->assertOk();
    }

    public function test_un_parent_ne_voit_que_ses_enfants(): void
    {
        $id = $this->eleve->id;

        foreach (['notes', 'absences', 'bulletins', 'emploi-du-temps'] as $page) {
            $this->actingAs($this->parent, 'sanctum')->getJson("/api/parent/eleve/$id/$page")->assertOk();
            $this->actingAs($this->autreParent, 'sanctum')->getJson("/api/parent/eleve/$id/$page")->assertForbidden();
        }
    }

    public function test_un_parent_ne_justifie_que_les_absences_de_ses_enfants(): void
    {
        $this->noter('MATH', 1, 10);
        $absence = DB::table('absences')->insertGetId([
            'eleve_id' => $this->eleve->id, 'matiere_id' => Matiere::value('id'), 'annee_scolaire_id' => $this->annee->id,
            'date_absence' => '2026-11-01', 'heure_debut' => '08:00', 'heure_fin' => '09:00', 'justifiee' => false,
        ]);

        $id = $this->eleve->id;
        $this->actingAs($this->autreParent, 'sanctum')->postJson("/api/parent/eleve/$id/absences/$absence/justifier", ['motif' => 'x'])->assertForbidden();
        $this->assertEquals(0, DB::table('absences')->value('justifiee'));
        $this->actingAs($this->parent, 'sanctum')->postJson("/api/parent/eleve/$id/absences/$absence/justifier", ['motif' => 'Malade'])->assertOk();
        $this->assertEquals(1, DB::table('absences')->value('justifiee'));
    }

    // ---------- Bulletins ----------

    public function test_moyenne_ponderee_par_le_coefficient_de_la_matiere(): void
    {
        $this->noter('MATH', 5, 18);
        $this->noter('SPORT', 1, 8);

        $this->assertEquals(16.33, $this->generer()->moyenne_generale); // (18×5 + 8×1) / 6
    }

    public function test_bareme_et_coefficient_de_la_classe(): void
    {
        $this->noter('MATH', 1, 30, bareme: 40, coefClasse: 4); // 15/20, coefficient 4 dans la classe
        $this->noter('SPORT', 1, 10);

        $this->assertEquals(14.0, $this->generer()->moyenne_generale); // (15×4 + 10) / 5
    }

    public function test_coefficient_des_evaluations_dans_une_matiere(): void
    {
        $this->noter('MATH', 3, 10, coefEvaluation: 1);
        $this->noter('MATH', 3, 16, coefEvaluation: 2);

        $this->assertEquals(14.0, $this->generer()->moyenne_generale); // (10 + 16×2) / 3
    }

    public function test_un_bulletin_reste_invisible_jusqu_a_sa_publication(): void
    {
        $this->noter('MATH', 5, 18);
        $bulletin = $this->generer();
        $id = $this->eleve->id;
        $eleve = $this->eleve->user;

        $this->assertSame('brouillon', $bulletin->status);
        $this->actingAs($this->admin, 'web')->get('/admin/bulletins?statut=brouillon')->assertOk()->assertSee('Brouillon');
        $this->get('/admin/bulletins?statut=publie')->assertOk()->assertSee('Aucun bulletin ne correspond');
        $this->get('/admin/bulletins/generate')->assertOk();
        $this->get("/admin/bulletins/{$bulletin->id}")->assertOk()->assertSee('est un brouillon');
        $this->assertSame(0, $this->parent->notifications()->count());
        $this->actingAs($this->parent, 'sanctum')->get("/api/parent/eleve/$id/bulletins/{$bulletin->id}/pdf")->assertNotFound();
        $this->actingAs($this->parent, 'sanctum')->getJson("/api/parent/eleve/$id/bulletins")->assertJsonCount(0, 'data');
        $this->actingAs($eleve, 'sanctum')->getJson("/api/eleve/bulletins/{$bulletin->id}")->assertNotFound();

        $this->actingAs($this->admin, 'web')->post('/admin/bulletins/publication', [
            'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id, 'periode' => 'Trimestre 1', 'action' => 'publier',
        ])->assertSessionHas('success', '1 bulletin(s) publié(s), 1 parent(s) notifié(s).');

        // Bulletin officiel en PDF dans l'application, pour l'élève et ses parents seulement
        $this->actingAs($this->parent, 'sanctum')->get("/api/parent/eleve/$id/bulletins/{$bulletin->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->autreParent, 'sanctum')->get("/api/parent/eleve/$id/bulletins/{$bulletin->id}/pdf")->assertForbidden();
        $this->actingAs($eleve, 'sanctum')->get("/api/eleve/bulletins/{$bulletin->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin, 'web')->get("/admin/bulletins/{$bulletin->id}/print")->assertOk()->assertSee('18,00');
        $this->actingAs($this->parent, 'sanctum')->getJson("/api/parent/eleve/$id/bulletins/{$bulletin->id}")->assertOk()->assertJsonPath('notes.0.coefficient', 5);
        $this->actingAs($eleve, 'sanctum')->getJson("/api/eleve/bulletins/{$bulletin->id}")->assertOk()->assertJsonPath('data.notes.0.coefficient', 5);
    }

    public function test_pages_admin_des_bulletins_et_appreciation_conservee(): void
    {
        $this->noter('MATH', 5, 18);
        $bulletin = $this->generer();
        $this->assertNotEmpty($bulletin->appreciation_generale);

        foreach (['', "/{$bulletin->id}", "/{$bulletin->id}/edit", "/{$bulletin->id}/print"] as $page) {
            $this->get("/admin/bulletins$page")->assertOk();
        }

        $this->put("/admin/bulletins/{$bulletin->id}", [
            'periode' => 'Trimestre 1', 'moyenne_generale' => 18, 'date_bulletin' => '2026-12-18', 'appreciation_generale' => 'Élève sérieuse.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Élève sérieuse.', $this->generer()->appreciation_generale);

        $this->patch("/admin/bulletins/{$bulletin->id}/publication");
        $this->assertTrue($bulletin->fresh()->isPublished());
    }

    public function test_une_note_ne_depasse_pas_le_bareme(): void
    {
        $this->noter('MATH', 1, 5, bareme: 10);
        $note = DB::table('notes')->value('id');

        $this->actingAs($this->admin)->put("/admin/notes/$note", ['note' => 12])->assertSessionHasErrors('note');
        $this->actingAs($this->admin)->put("/admin/notes/$note", ['note' => 9])->assertSessionHasNoErrors();
    }
}
