<?php

namespace Tests\Feature;

use App\Models\{Absence, AnneeScolaire, Bulletin, Classe, ClasseMatiere, Eleve, EleveParent, EmploiDuTemps, Enseignant, EnseignantMatiereClasse, Etablissement, Evaluation, Inscription, Matiere, Note, Notification, ParentEleve, Reinscription, User};
use App\Support\Cloisonnement;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EtablissementTest extends TestCase
{
    use RefreshDatabase;

    private const MODELES = [
        User::class, AnneeScolaire::class, Classe::class, Matiere::class, Eleve::class, Enseignant::class, ParentEleve::class,
        Absence::class, Bulletin::class, ClasseMatiere::class, EleveParent::class, EmploiDuTemps::class, EnseignantMatiereClasse::class,
        Evaluation::class, Inscription::class, Note::class, Notification::class, Reinscription::class,
    ];

    private array $a;
    private array $b;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'super_admin'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->a = $this->ecole(Etablissement::query()->sole(), 'Alpha');
        $this->b = $this->ecole(Etablissement::create(['nom' => 'Collège Bêta', 'prefixe_matricule' => 'bet']), 'Zbeta');
    }

    private function ecole(Etablissement $etablissement, string $nom): array
    {
        return app(EtablissementCourant::class)->pour($etablissement, function () use ($etablissement, $nom) {
            $compte = function (string $role) use ($nom) {
                $user = User::factory()->create(['name' => "$nom $role"]);
                $user->forceFill(['is_active' => true])->save();
                $user->assignRole($role);

                return $user;
            };
            $personne = ['nom' => $nom, 'prenom' => 'Zoé', 'genre' => 'f', 'telephone' => '1', 'adresse' => 'x', 'statut' => true, 'date_naissance' => '2012-01-01', 'lieu_naissance' => 'x'];

            $annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-10-01', 'date_fin' => '2027-06-30', 'active' => true]);
            $classe = Classe::create(['nom' => "$nom 6A", 'niveau' => '6ème', 'capacite' => 40, 'annee_scolaire_id' => $annee->id]);
            $matiere = Matiere::create(['nom' => "$nom Maths", 'code' => 'MATH', 'coefficient' => 2]);
            $eleve = Eleve::create($personne + ['user_id' => $compte('eleve')->id, 'matricule' => Eleve::genererMatricule($nom), 'date_inscription' => '2026-10-01']);
            $enseignant = Enseignant::create($personne + ['user_id' => $compte('enseignant')->id, 'matricule' => Enseignant::genererMatricule($nom), 'specialite' => 'Maths', 'email' => strtolower($nom) . '@prof.test']);
            $parent = ParentEleve::create($personne + ['user_id' => $compte('parent')->id]);
            $ids = ['eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $annee->id];

            $eleve->parents()->attach($parent->id, ['lien_parental' => 'Parent']);
            $inscription = Inscription::create($ids + ['date_inscription' => '2026-10-01', 'statut' => 'inscrit']);
            $evaluation = Evaluation::create(['enseignant_id' => $enseignant->id, 'classe_id' => $classe->id, 'matiere_id' => $matiere->id, 'annee_scolaire_id' => $annee->id, 'type' => 'devoir', 'nom' => "$nom Devoir", 'date_evaluation' => '2026-11-01', 'bareme' => 20, 'coefficient' => 1, 'periode' => 'Trimestre 1']);

            return [
                'etablissement' => $etablissement,
                'admin' => $compte('administrateur'),
                'annee' => $annee, 'classe' => $classe, 'matiere' => $matiere, 'eleve' => $eleve, 'enseignant' => $enseignant,
                'parent' => $parent, 'inscription' => $inscription, 'evaluation' => $evaluation,
                'note' => Note::create(['eleve_id' => $eleve->id, 'evaluation_id' => $evaluation->id, 'note' => 12]),
                'bulletin' => Bulletin::create($ids + ['periode' => 'Trimestre 1', 'moyenne_generale' => 12, 'date_bulletin' => '2026-12-18', 'status' => 'publie']),
                'absence' => Absence::create(['eleve_id' => $eleve->id, 'matiere_id' => $matiere->id, 'annee_scolaire_id' => $annee->id, 'date_absence' => '2026-11-02', 'heure_debut' => '08:00', 'motif' => "$nom motif"]),
                'reinscription' => Reinscription::create($ids + ['date_reinscription' => '2026-10-01', 'statut' => 'en_attente']),
                'emploi' => EmploiDuTemps::create(['classe_id' => $classe->id, 'matiere_id' => $matiere->id, 'enseignant_id' => $enseignant->id, 'annee_scolaire_id' => $annee->id, 'jour' => 'Lundi', 'heure_debut' => '08:00', 'heure_fin' => '09:00']),
                'cm' => ClasseMatiere::create(['classe_id' => $classe->id, 'matiere_id' => $matiere->id, 'coefficient' => 2]),
                'emc' => EnseignantMatiereClasse::create(['enseignant_id' => $enseignant->id, 'classe_id' => $classe->id, 'matiere_id' => $matiere->id, 'annee_scolaire_id' => $annee->id]),
                'notification' => Notification::create(['user_id' => $eleve->user_id, 'type' => 'info', 'title' => "$nom titre", 'message' => 'x']),
            ];
        });
    }

    public function test_chaque_table_scolaire_est_cloisonnee(): void
    {
        $horsEcole = ['etablissements', 'bulletin_note'];

        foreach (Schema::getTables() as $table) {
            foreach (Schema::getColumnListing($table['name']) as $colonne) {
                if (isset(Cloisonnement::REFERENCES[$colonne]) && !in_array($table['name'], $horsEcole, true)) {
                    $this->assertTrue(Cloisonnement::concerne($table['name']), "La table {$table['name']} n'est pas cloisonnée.");
                }
            }
        }

        foreach (self::MODELES as $modele) {
            $this->assertTrue((new $modele)->hasGlobalScope('etablissement'), $modele);
            $this->assertTrue(Cloisonnement::concerne((new $modele)->getTable()), $modele);
        }
    }

    public function test_chacun_ne_voit_que_son_etablissement(): void
    {
        foreach (self::MODELES as $modele) {
            $this->assertGreaterThanOrEqual(2, $modele::withoutGlobalScopes()->count(), $modele);
        }

        foreach ([[$this->a, $this->b], [$this->b, $this->a]] as [$ici, $ailleurs]) {
            $this->actingAs($ici['admin']);

            foreach (self::MODELES as $modele) {
                $this->assertGreaterThan(0, $modele::count(), $modele);
                $this->assertLessThan($modele::withoutGlobalScopes()->count(), $modele::count(), $modele);
            }
            foreach ($ailleurs as $element) {
                if (!$element instanceof Etablissement) {
                    $this->assertNull($element::find($element->id), $element::class);
                }
            }
            // Un « ou » dans une recherche ne contourne pas le filtre
            $this->assertSame(1, Eleve::where('nom', 'rien')->orWhere('nom', 'like', '%')->count());
        }
    }

    public function test_compte_sans_etablissement_ne_voit_rien_sauf_super_admin(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['etablissement_id' => null])->save();

        $this->actingAs($user);
        $this->assertSame(0, Eleve::count());

        $user->assignRole('super_admin');
        $this->assertSame(2, Eleve::count());

        // Le rôle seul ne suffit pas : un compte rattaché à une école reste limité à cette école
        $this->a['admin']->assignRole('super_admin');
        $this->actingAs($this->a['admin']);
        $this->assertSame(1, Eleve::count());
    }

    public function test_pages_admin_introuvables_pour_une_autre_ecole(): void
    {
        $b = $this->b;
        $pages = [
            "/admin/eleves/{$b['eleve']->id}", "/admin/eleves/{$b['eleve']->id}/edit", "/admin/eleves/{$b['eleve']->id}/parcours",
            "/admin/classes/{$b['classe']->id}", "/admin/classes/{$b['classe']->id}/eleves", "/admin/matieres/{$b['matiere']->id}",
            "/admin/notes/{$b['note']->id}", "/admin/bulletins/{$b['bulletin']->id}", "/admin/bulletins/{$b['bulletin']->id}/print",
            "/admin/evaluations/{$b['evaluation']->id}", "/admin/inscriptions/{$b['inscription']->id}", "/admin/parents/{$b['parent']->id}",
            "/admin/enseignants/{$b['enseignant']->id}", "/admin/users/{$b['admin']->id}", "/admin/annee-scolaires/{$b['annee']->id}/edit",
        ];

        $this->actingAs($this->b['admin']);
        foreach ($pages as $page) {
            $this->assertNotSame(404, $this->get($page)->status(), "$page n'existe pas : le test ne prouverait rien.");
        }

        $this->actingAs($this->a['admin']);
        foreach ($pages as $page) {
            $this->assertStringNotContainsString('Zbeta', (string) $this->get($page)->assertStatus(404)->getContent(), $page);
        }
        foreach (['/admin/eleves', '/admin/classes', '/admin/notes', '/admin/users', '/admin/inscriptions', '/search?q=Z'] as $liste) {
            $this->get($liste)->assertOk()->assertDontSee('Zbeta');
        }

        $this->delete("/admin/eleves/{$b['eleve']->id}")->assertNotFound();
        $this->delete("/admin/notes/{$b['note']->id}")->assertNotFound();
        $this->assertDatabaseHas('eleves', ['id' => $b['eleve']->id]);
        $this->assertDatabaseHas('notes', ['id' => $b['note']->id]);
    }

    public function test_formulaires_refusent_les_elements_d_une_autre_ecole(): void
    {
        $this->actingAs($this->a['admin'])->post('/admin/notes', [
            'eleve_id' => $this->b['eleve']->id, 'evaluation_id' => $this->a['evaluation']->id, 'note' => 15,
        ])->assertSessionHasErrors('eleve_id');

        $verifier = fn ($regle, $valeur) => Validator::make(['x' => $valeur], ['x' => $regle])->passes();
        foreach (['eleves' => 'eleve', 'classes' => 'classe', 'notes' => 'note', 'bulletins' => 'bulletin', 'evaluations' => 'evaluation', 'users' => 'admin'] as $table => $cle) {
            $this->assertTrue($verifier("exists:$table,id", $this->a[$cle]->id), $table);
            $this->assertFalse($verifier("exists:$table,id", $this->b[$cle]->id), $table);
        }
        $this->assertFalse($verifier(['array', 'exists:eleves,id'], [$this->a['eleve']->id, $this->b['eleve']->id]));

        // Codes de matière et noms d'année : libres d'une école à l'autre ; e-mails : uniques partout
        Matiere::withoutGlobalScopes()->whereKey($this->b['matiere']->id)->update(['code' => 'CHIMIE']);
        $this->assertTrue($verifier('unique:matieres,code', 'CHIMIE'));
        $this->assertFalse($verifier('unique:matieres,code', 'MATH'));
        $this->assertFalse($verifier('unique:users,email', $this->b['admin']->email));
    }

    public function test_enregistrement_direct_refuse_aussi_une_autre_ecole(): void
    {
        $this->actingAs($this->a['admin']);

        foreach ([
            fn () => Note::create(['eleve_id' => $this->b['eleve']->id, 'evaluation_id' => $this->a['evaluation']->id, 'note' => 9]),
            fn () => Note::create(['eleve_id' => $this->a['eleve']->id, 'evaluation_id' => $this->b['evaluation']->id, 'note' => 9]),
            fn () => $this->a['eleve']->update(['classe_id' => $this->b['classe']->id]),
            fn () => $this->a['eleve']->parents()->attach($this->b['parent']->id, ['lien_parental' => 'Parent']),
        ] as $i => $action) {
            try {
                $action();
                $this->fail("L'action $i aurait dû être refusée.");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        // L'établissement vient toujours du compte connecté, jamais du formulaire
        $matiere = new Matiere(['nom' => 'Physique', 'code' => 'PHY', 'coefficient' => 1]);
        $matiere->etablissement_id = $this->b['etablissement']->id;
        $matiere->save();
        $this->assertSame($this->a['etablissement']->id, $matiere->fresh()->etablissement_id);
    }

    public function test_api_mobile_cloisonnee(): void
    {
        $jeton = function (User $user) {
            $this->app['auth']->forgetGuards();

            return ['Authorization' => 'Bearer ' . $user->createToken('t')->plainTextToken];
        };
        $parent = $this->a['parent']->user;

        $this->getJson("/api/parent/eleve/{$this->a['eleve']->id}/notes", $jeton($parent))->assertOk();
        $this->assertContains($this->getJson("/api/parent/eleve/{$this->b['eleve']->id}/notes", $jeton($parent))->status(), [403, 404]);

        $reponse = $this->getJson('/api/admin/users', $jeton($this->a['admin']))->assertOk();
        $this->assertStringNotContainsString('Zbeta', $reponse->getContent());
        $this->assertStringContainsString('Alpha', $reponse->getContent());
    }

    public function test_annee_active_propre_a_chaque_ecole(): void
    {
        $annee = app(EtablissementCourant::class)->pour($this->a['etablissement'], fn () => AnneeScolaire::create(['nom' => '2027-2028', 'date_debut' => '2027-10-01', 'date_fin' => '2028-06-30', 'active' => false]));

        $this->actingAs($this->a['admin']);
        AnneeScolaire::where('active', true)->update(['active' => false]);
        $annee->update(['active' => true]);

        $this->assertSame(1, DB::table('annee_scolaires')->where(['etablissement_id' => $this->b['etablissement']->id, 'active' => true])->count());
    }

    public function test_matricules_avec_prefixe_et_suite_des_anciens_numeros(): void
    {
        $an = date('Y');
        $this->assertSame("BET-{$an}Z0001", $this->b['eleve']->matricule);
        $this->assertSame("BET-ENS{$an}Z0001", $this->b['enseignant']->matricule);
        $this->assertSame("BET-PAR{$an}Z0001", $this->b['parent']->matricule);

        $this->actingAs($this->b['admin']);
        $this->b['eleve']->update(['matricule' => "{$an}B0041"]);
        $this->assertSame("BET-{$an}E0042", Eleve::genererMatricule('Éyenga'));
        $this->b['eleve']->update(['matricule' => "BET-{$an}B9999"]);
        $this->assertSame("BET-{$an}X10000", Eleve::genererMatricule('  '));
    }

    public function test_etablissement_desactive_bloque_connexion_et_sessions(): void
    {
        $eleve = $this->b['eleve'];
        $acces = ['role' => 'eleve', 'matricule' => $eleve->matricule, 'date_naissance' => $eleve->date_naissance->format('Y-m-d')];
        $this->postJson('/api/login', $acces)->assertOk();
        $jeton = ['Authorization' => 'Bearer ' . $eleve->user->createToken('t')->plainTextToken];
        $this->b['etablissement']->update(['actif' => false]);

        $this->post('/login', ['credential' => $eleve->matricule, 'password' => 'password'])->assertSessionHasErrors(['credential' => User::MESSAGE_ETABLISSEMENT_DESACTIVE]);
        $this->assertGuest();
        $this->postJson('/api/login', $acces)->assertStatus(422);
        $this->getJson('/api/eleve/notes', $jeton)->assertForbidden()->assertJsonPath('code', 'etablissement_desactive');

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->b['admin']->fresh(), 'web')->get('/admin/eleves')->assertRedirect('/admin/login');
        $this->assertGuest('web');
        $this->assertDatabaseHas('eleves', ['id' => $eleve->id]);

        $this->actingAs($this->a['admin'], 'web')->get('/admin/eleves')->assertOk();
    }

    public function test_etablissement_avec_eleves_non_supprimable(): void
    {
        $this->expectException(\LogicException::class);
        $this->b['etablissement']->delete();
    }
    public function test_l_adresse_e_mail_de_l_enseignant_est_obligatoire_et_sert_a_se_connecter(): void
    {
        $a = $this->a;
        $prof = $a['enseignant'];
        $this->actingAs($a['admin']);

        $champs = ['user_id' => $prof->user_id, 'nom' => $prof->nom, 'prenom' => $prof->prenom, 'genre' => 'm', 'date_naissance' => '1990-01-01', 'lieu_naissance' => 'X', 'adresse' => 'Y'];
        $this->put(route('admin.enseignants.update', $prof), $champs)->assertSessionHasErrors('email');
        // Une adresse déjà prise par un autre compte est refusée
        $this->put(route('admin.enseignants.update', $prof), $champs + ['email' => $a['admin']->email])->assertSessionHasErrors('email');

        $this->put(route('admin.enseignants.update', $prof), $champs + ['email' => 'nouvelle@prof.test'])->assertSessionHasNoErrors();
        $this->assertSame('nouvelle@prof.test', $prof->user->fresh()->email);

        $this->post('/logout');
        $this->post('/login', ['credential' => 'nouvelle@prof.test', 'password' => 'password', 'role' => 'enseignant'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($prof->user);
    }
}
