<?php

namespace Tests\Feature;

use App\Models\{AnneeScolaire, Classe, Eleve, EleveParent, Etablissement, Evaluation, Inscription, JournalAction, Matiere, Note, Notification, ParentEleve, User};
use App\Mail\RelancePaiement;
use App\Services\SauvegardeService;
use App\Support\EtablissementCourant;
use App\Support\PdfListe;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FinitionsTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $ecole;
    private Etablissement $autre;
    private User $admin;
    private User $super;
    private AnneeScolaire $annee;
    private Classe $classe;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable', 'super_admin'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        $this->autre = Etablissement::create(['nom' => 'Autre école', 'prefixe_matricule' => 'AUT']);
        $this->admin = $this->compte('administrateur', $this->ecole);
        $this->super = User::factory()->create(['is_active' => true]);
        $this->super->forceFill(['etablissement_id' => null])->saveQuietly();
        $this->super->assignRole('super_admin');
        $this->actingAs($this->admin);
        $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
        $this->classe = Classe::create(['nom' => 'CE1 A', 'niveau' => 'CE1', 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]);
        DB::table('journal_actions')->delete();
    }

    private function compte(string $role, Etablissement $ecole): User
    {
        return app(EtablissementCourant::class)->pour($ecole, function () use ($role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role);

            return $user->fresh();
        });
    }

    private function eleve(string $nom): Eleve
    {
        $eleve = Eleve::create(['nom' => $nom, 'prenom' => 'Awa', 'genre' => 'f', 'date_naissance' => '2017-01-01', 'lieu_naissance' => 'x', 'adresse' => 'x', 'date_inscription' => '2026-10-01', 'statut' => true, 'classe_id' => $this->classe->id]);
        Inscription::create(['eleve_id' => $eleve->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id, 'date_inscription' => '2026-10-01', 'statut' => 'inscrit']);

        return $eleve;
    }

    private function parentEleve(): ParentEleve
    {
        return ParentEleve::create(['nom' => 'Mabiala', 'prenom' => 'Paul', 'genre' => 'm', 'telephone' => '060000000', 'adresse' => 'x', 'statut' => true]);
    }

    public function test_le_journal_garde_les_notes_corrigees_et_les_suppressions(): void
    {
        $eleve = $this->eleve('Nkouka');
        $matiere = Matiere::create(['nom' => 'Maths', 'code' => 'M', 'coefficient' => 2]);
        $evaluation = Evaluation::create(['classe_id' => $this->classe->id, 'matiere_id' => $matiere->id, 'annee_scolaire_id' => $this->annee->id, 'type' => 'devoir', 'nom' => 'Devoir 1', 'date_evaluation' => '2026-11-01', 'bareme' => 20, 'coefficient' => 1, 'periode' => 'Trimestre 1']);
        $note = Note::create(['eleve_id' => $eleve->id, 'evaluation_id' => $evaluation->id, 'note' => 8]);
        $this->assertSame(0, JournalAction::count());

        $note->update(['observation' => 'Bien']);
        $this->assertSame(0, JournalAction::count());

        $note->update(['note' => 14.5]);
        $ligne = JournalAction::query()->sole();
        $this->assertSame(['modification', 'Note', $this->admin->name, $this->ecole->id], [$ligne->action, $ligne->objet, $ligne->auteur, $ligne->etablissement_id]);
        $this->assertStringContainsString('Nkouka Awa', $ligne->description);
        $this->assertStringContainsString('8 → 14,5', $ligne->description);

        $note->delete();
        $this->assertSame('suppression', JournalAction::query()->latest('id')->first()->action);
        $this->assertEquals(14.5, JournalAction::query()->latest('id')->first()->details['note']);

        $this->assertThrows(fn () => JournalAction::query()->first()->forceFill(['auteur' => 'x'])->save(), \LogicException::class);
        $this->assertThrows(fn () => JournalAction::query()->first()->delete(), \LogicException::class);
    }

    public function test_le_journal_suit_les_comptes_et_les_roles(): void
    {
        $compte = $this->compte('comptable', $this->ecole);
        $roles = fn (string ...$noms) => Role::query()->whereIn('name', $noms)->pluck('id')->all();

        $this->put(route('admin.users.update', $compte), ['name' => $compte->name, 'email' => $compte->email, 'is_active' => 1, 'roles' => $roles('comptable')])->assertSessionHasNoErrors();
        $this->assertSame(0, JournalAction::count());

        $this->put(route('admin.users.update', $compte), ['name' => $compte->name, 'email' => $compte->email, 'is_active' => 1, 'roles' => $roles('administrateur')])->assertSessionHasNoErrors();
        $this->assertStringContainsString('comptable → administrateur', JournalAction::query()->where('action', 'role')->sole()->description);

        $this->patch(route('admin.users.deactivate', $compte));
        $this->post(route('admin.users.reset-password', $compte));
        $this->assertSame(1, JournalAction::query()->where('action', 'compte')->count());
        $this->assertSame(1, JournalAction::query()->where('action', 'mot_de_passe')->count());

        $this->delete(route('admin.users.destroy', $compte));
        $ligne = JournalAction::query()->where('action', 'suppression')->where('objet', 'Compte')->sole();
        $this->assertArrayNotHasKey('password', $ligne->details);
    }

    public function test_les_comptes_utilisateurs_et_le_dernier_administrateur(): void
    {
        $roles = fn (string ...$noms) => Role::query()->whereIn('name', $noms)->pluck('id')->all();

        $this->get(route('admin.users.index', ['role' => 'administrateur', 'status' => 'active']))->assertOk()->assertSee($this->admin->email);
        $this->get(route('admin.users.create'))->assertOk()->assertSee('Créer l\'utilisateur');
        $this->get(route('admin.users.edit', $this->admin))->assertOk()->assertSee('dernier administrateur actif');
        $this->get(route('admin.users.show', $this->admin))->assertOk()->assertSee('Vous ne pouvez ni désactiver ni supprimer');

        // Sans date de naissance ni genre, la fiche enseignant ne pourrait pas être créée : le compte est refusé
        $this->post(route('admin.users.store'), ['name' => 'Sans Fiche', 'email' => 'sans.fiche@exemple.test', 'roles' => $roles('enseignant')])->assertSessionHasErrors(['date_naissance', 'genre']);
        $this->assertFalse(User::query()->where('email', 'sans.fiche@exemple.test')->exists());

        $reponse = $this->post(route('admin.users.store'), ['name' => 'Nouveau Prof', 'email' => 'nouveau.prof@exemple.test', 'roles' => $roles('enseignant'), 'is_active' => 1, 'specialite' => 'Maths', 'genre' => 'f', 'date_naissance' => '1990-05-01']);
        $prof = User::query()->where('email', 'nouveau.prof@exemple.test')->sole();
        $reponse->assertRedirect(route('admin.users.show', $prof));
        $this->get(route('admin.users.show', $prof))->assertOk()->assertSee('Fiche enseignant');

        // Le dernier administrateur actif garde son rôle, son compte et ne se supprime pas
        $this->put(route('admin.users.update', $this->admin), ['name' => $this->admin->name, 'email' => $this->admin->email, 'is_active' => 1, 'roles' => $roles('comptable')])->assertSessionHasErrors('roles');
        $this->put(route('admin.users.update', $this->admin), ['name' => $this->admin->name, 'email' => $this->admin->email, 'is_active' => 0, 'roles' => $roles('administrateur')])->assertSessionHasErrors('roles');
        $this->delete(route('admin.users.destroy', $this->admin))->assertSessionHas('error');
        $this->patch(route('admin.users.toggle-status', $this->admin))->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_active && $this->admin->fresh()->hasRole('administrateur'));

        $this->delete(route('admin.users.destroy', $prof))->assertRedirect();
        $this->assertNull(User::find($prof->id));
    }

    public function test_chacun_lit_le_journal_de_son_ecole(): void
    {
        $this->eleve('Secretalpha')->inscriptions()->first()->delete();
        $adminAutre = $this->compte('administrateur', $this->autre);

        $this->get(route('admin.journal'))->assertOk()->assertSee('Secretalpha');
        $this->get(route('admin.journal', ['action' => 'suppression', 'objet' => 'Inscription', 'q' => 'Secret', 'du' => now()->toDateString(), 'au' => now()->toDateString()]))->assertSee('Secretalpha');
        $this->get(route('admin.journal', ['action' => 'role']))->assertDontSee('Secretalpha');
        $this->get(route('plateforme.journal'))->assertStatus(403);

        $this->actingAs($adminAutre)->get(route('admin.journal'))->assertOk()->assertDontSee('Secretalpha');
        $this->actingAs($this->super)->get(route('plateforme.journal'))->assertOk()->assertSee('Secretalpha')->assertSee($this->ecole->nom);
        $this->get(route('plateforme.journal', ['ecole' => $this->autre->id]))->assertDontSee('Secretalpha');
        $this->actingAs($this->compte('comptable', $this->ecole))->get(route('admin.journal'))->assertForbidden();
    }

    public function test_une_ecole_supprimee_laisse_sa_trace(): void
    {
        $this->actingAs($this->super)->delete(route('plateforme.etablissements.destroy', $this->autre))->assertSessionHas('success');
        $this->assertSame('Autre école', JournalAction::query()->where('objet', 'Établissement')->sole()->description);
    }

    public function test_le_lien_parental_suit_le_bon_enfant(): void
    {
        [$a, $b, $c] = [$this->eleve('Aaa'), $this->eleve('Bbb'), $this->eleve('Ccc')];
        $parent = $this->parentEleve();
        $fiche = ['nom' => 'Mabiala', 'prenom' => 'Paul', 'genre' => 'm', 'telephone' => '060000000', 'adresse' => 'x'];
        $liens = fn () => EleveParent::query()->where('parent_eleve_id', $parent->id)->pluck('lien_parental', 'eleve_id')->all();

        $this->put(route('admin.parents.update', $parent), $fiche + ['eleve_ids' => [$b->id, $c->id], 'liens_parentaux' => [$b->id => 'mere', $c->id => 'tuteur']])->assertSessionHasNoErrors();
        $this->assertEquals([$b->id => 'mere', $c->id => 'tuteur'], $liens());

        DB::table('journal_actions')->delete();
        $this->put(route('admin.parents.update', $parent), $fiche + ['eleve_ids' => [$c->id, $a->id], 'liens_parentaux' => [$c->id => 'tuteur', $a->id => 'pere']])->assertSessionHasNoErrors();
        $this->assertEquals([$c->id => 'tuteur', $a->id => 'pere'], $liens());
        $this->assertStringContainsString('Bbb', JournalAction::query()->sole()->description);

        $this->get(route('admin.parents.edit', $parent))->assertOk()->assertSee("liens_parentaux[$a->id]", false);

        $this->post(route('admin.parents.store'), ['nom' => 'Neuf', 'telephone' => '061111111', 'eleve_ids' => [$c->id], 'liens_parentaux' => [$c->id => 'mere']] + $fiche)->assertSessionHasNoErrors();
        $this->assertSame('mere', EleveParent::query()->latest('id')->first()->lien_parental);
    }

    public function test_les_listes_ne_multiplient_pas_les_requetes(): void
    {
        $parent = $this->parentEleve();
        $pages = ['admin.parents.create', 'admin.eleves.export', 'admin.eleves.export.excel', 'admin.eleve-parents.export.excel', 'admin.absences.create', 'admin.parents.index'];
        $mesurer = function () use ($pages) {
            $n = [];
            foreach ($pages as $page) {
                DB::flushQueryLog();
                DB::enableQueryLog();
                $reponse = $this->get(route($page))->assertOk();
                $reponse->baseResponse instanceof \Symfony\Component\HttpFoundation\StreamedResponse && $reponse->streamedContent();
                $n[$page] = count(DB::getQueryLog());
                DB::disableQueryLog();
            }

            return $n;
        };

        foreach (range(1, 2) as $i) {
            $this->eleve("Un$i")->parents()->attach($parent->id, ['lien_parental' => 'pere']);
        }
        $avant = $mesurer();

        foreach (range(1, 15) as $i) {
            $this->eleve("Deux$i")->parents()->attach($parent->id, ['lien_parental' => 'pere']);
        }

        foreach ($mesurer() as $page => $n) {
            $this->assertLessThanOrEqual($avant[$page] + 3, $n, $page);
        }
    }

    public function test_export_csv_des_eleves(): void
    {
        $this->eleve('Nkouka');
        $csv = $this->get(route('admin.eleves.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Nkouka', $csv);
        $this->assertStringContainsString('"CE1 A",2026-2027', $csv);
    }

    public function test_un_pdf_trop_long_est_refuse_avec_un_conseil(): void
    {
        $this->assertThrows(fn () => PdfListe::verifier(PdfListe::MAXIMUM + 1, 'x'), \Illuminate\Http\Exceptions\HttpResponseException::class);
        PdfListe::verifier(PdfListe::MAXIMUM, 'x');

        $ligne = ['etablissement_id' => $this->ecole->id, 'nom' => 'X', 'prenom' => 'Y', 'genre' => 'f', 'date_naissance' => '2017-01-01', 'lieu_naissance' => 'x', 'adresse' => 'x', 'date_inscription' => '2026-10-01', 'statut' => 1];
        foreach (array_chunk(range(0, PdfListe::MAXIMUM), 50) as $lot) {
            DB::table('eleves')->insert(array_map(fn ($i) => $ligne + ['matricule' => "T$i"], $lot));
        }
        $this->get(route('admin.eleves.exports.pdf'))->assertRedirect()->assertSessionHas('error', fn ($m) => str_contains($m, 'Excel'));
    }

    public function test_les_relances_partent_en_differe_et_les_taches_sont_planifiees(): void
    {
        $this->assertTrue(is_subclass_of(RelancePaiement::class, ShouldQueue::class));
        $this->artisan('schedule:list')->expectsOutputToContain('queue:work')->assertSuccessful();
        $this->artisan('schedule:list')->expectsOutputToContain('sauvegarde:creer');
    }

    public function test_une_sauvegarde_impossible_se_voit(): void
    {
        // La base de test (SQLite) n'est pas prise en charge : l'échec doit prévenir le super administrateur.
        $dossier = sys_get_temp_dir() . '/sauvegardes-' . uniqid();
        $this->app->useStoragePath($stockage = sys_get_temp_dir() . '/stockage-' . uniqid());
        File::ensureDirectoryExists("$stockage/framework/views");
        config(['sauvegarde.dossier' => $dossier]);

        try {
            $this->assertFalse(app(SauvegardeService::class)->etat()['a_jour']);
            auth()->logout(); // comme la tâche planifiée
            $this->artisan('sauvegarde:creer')->assertFailed();
            $this->assertSame([], glob("$dossier/*"));
            $this->assertSame(1, Notification::withoutGlobalScopes()->where('user_id', $this->super->id)->where('title', 'Sauvegarde impossible')->count());
            $this->actingAs($this->super)->get(route('plateforme.etablissements.index'))->assertOk()->assertSee('Aucune sauvegarde automatique')->assertSee('Sauvegarde impossible pour une base sqlite');
        } finally {
            File::deleteDirectory($dossier);
            File::deleteDirectory($stockage);
        }
    }

    public function test_recherche_et_notifications(): void
    {
        $this->eleve('Zebulon');
        $this->get(route('search', ['q' => 'Zebu']))->assertOk()->assertSee('Élèves (1)')->assertSee('Zebulon');
        $this->get(route('search', ['q' => 'introuvable']))->assertOk()->assertSee('Aucun résultat');

        \App\Models\Notification::create(['user_id' => $this->admin->id, 'type' => 'warning', 'title' => 'Réunion de rentrée', 'message' => 'Lundi', 'read' => false]);
        $this->get(route('notifications.index'))->assertOk()->assertSee('Réunion de rentrée')->assertSee('1 non lue(s)');
        $this->get(route('notifications.index', ['statut' => 'lu']))->assertOk()->assertSee('Aucune notification ne correspond');
    }

    public function test_une_seule_page_pour_le_compte(): void
    {
        $this->get(route('settings.index'))->assertRedirect('/profile');
        $this->get(route('profile.edit'))->assertRedirect(route('profile.show') . '#informations');
        $this->get(route('profile.show'))->assertOk()->assertSee('id="informations"', false)->assertSee('id="mot-de-passe"', false)
            ->assertSee('dernier administrateur actif');

        // Le dernier administrateur ne peut pas supprimer son propre compte
        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertNotNull($this->admin->fresh());
    }
}
