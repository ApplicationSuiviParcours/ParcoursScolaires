<?php

namespace Tests\Feature;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InscriptionsEtImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private AnneeScolaire $annee;
    private Classe $classe;
    private Classe $autreClasse;
    private Evaluation $evaluation;
    private Enseignant $enseignant;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->admin = $this->compte('administrateur');
        $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-10-01', 'date_fin' => '2027-06-30', 'active' => true]);
        $this->classe = Classe::create(['nom' => '6ème A', 'niveau' => '6ème', 'capacite' => 40, 'annee_scolaire_id' => $this->annee->id]);
        $this->autreClasse = Classe::create(['nom' => '6ème B', 'niveau' => '6ème', 'capacite' => 40, 'annee_scolaire_id' => $this->annee->id]);
        $this->enseignant = Enseignant::create([
            'user_id' => $this->compte('enseignant')->id, 'matricule' => 'ENS001', 'nom' => 'Prof', 'prenom' => 'Paul', 'genre' => 'm',
            'date_naissance' => '1980-01-01', 'lieu_naissance' => 'x', 'telephone' => '1', 'adresse' => 'x', 'email' => 'prof@example.test',
            'specialite' => 'Maths', 'date_recrutement' => '2020-01-01', 'statut' => true,
        ]);
        $this->evaluation = Evaluation::create([
            'enseignant_id' => $this->enseignant->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id,
            'matiere_id' => Matiere::create(['code' => 'MAT', 'nom' => 'Maths', 'coefficient' => 4])->id,
            'type' => 'devoir', 'nom' => 'Devoir 1', 'date_evaluation' => '2026-11-01', 'bareme' => 40, 'coefficient' => 1, 'periode' => 'Trimestre 1',
        ]);
    }

    private function compte(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => true, 'must_change_password' => false])->save();
        $user->assignRole($role);

        return $user;
    }

    private function eleve(string $matricule, string $nom = 'Alpha', string $prenom = 'Béa', bool $inscrit = true): Eleve
    {
        $eleve = Eleve::create([
            'matricule' => $matricule, 'nom' => $nom, 'prenom' => $prenom, 'date_naissance' => '2012-01-01', 'lieu_naissance' => 'x',
            'genre' => 'f', 'adresse' => 'x', 'date_inscription' => '2026-10-01', 'statut' => true,
        ]);
        if ($inscrit) {
            $this->inscrire($eleve, $this->classe);
        }

        return $eleve;
    }

    private function inscrire(Eleve $eleve, Classe $classe, $statut = true): Inscription
    {
        return Inscription::create([
            'eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $this->annee->id,
            'date_inscription' => '2026-10-01', 'statut' => $statut,
        ]);
    }

    private function importer(string $csv, array $options = [])
    {
        return $this->actingAs($this->admin)->from('/admin/notes/import')->post('/admin/notes/import', $options + [
            'evaluation_id' => $this->evaluation->id,
            'fichier' => UploadedFile::fake()->createWithContent('notes.csv', $csv),
        ]);
    }

    // ---------- Inscriptions ----------

    public function test_une_seule_inscription_active_par_annee(): void
    {
        $eleve = $this->eleve('2026A0001');

        $this->inscrire($eleve, $this->autreClasse, false); // une inscription désactivée reste permise

        $this->expectException(ValidationException::class);
        $this->inscrire($eleve, $this->autreClasse);
    }

    public function test_la_base_refuse_aussi_le_doublon(): void
    {
        $eleve = $this->eleve('2026A0001');

        $this->expectException(QueryException::class);
        DB::table('inscriptions')->insert([
            'eleve_id' => $eleve->id, 'classe_id' => $this->autreClasse->id, 'annee_scolaire_id' => $this->annee->id,
            'date_inscription' => '2026-10-01', 'statut' => 'inscrit',
        ]);
    }

    public function test_reactiver_un_doublon_est_refuse_avec_un_message(): void
    {
        $eleve = $this->eleve('2026A0001');
        $ancienne = $this->inscrire($eleve, $this->autreClasse, false);

        $this->actingAs($this->admin)->patch("/admin/inscriptions/{$ancienne->id}/toggle-status")->assertSessionHasErrors('eleve_id');

        $this->assertEquals('0', $ancienne->fresh()->statut);
        $this->assertEquals($this->classe->id, $eleve->fresh()->classe_id);
    }

    public function test_une_inscription_reste_modifiable_malgre_une_ancienne_desactivee(): void
    {
        $eleve = $this->eleve('2026A0001');
        $this->inscrire($eleve, $this->autreClasse, false);
        $active = $eleve->inscriptions()->actives()->sole();

        $this->actingAs($this->admin)->put("/admin/inscriptions/{$active->id}", [
            'eleve_id' => $eleve->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id,
            'date_inscription' => '2026-10-02', 'statut' => 1, 'observation' => 'corrigée',
        ])->assertSessionHasNoErrors();

        $this->assertEquals('corrigée', $active->fresh()->observation);
    }

    public function test_la_liste_des_eleves_affiche_la_classe_active(): void
    {
        $eleve = $this->eleve('2026A0001');
        $ancienne = $this->inscrire($eleve, $this->autreClasse, false);
        DB::table('inscriptions')->where('id', $ancienne->id)->update(['created_at' => now()->addMinute()]);

        $eleves = $this->actingAs($this->admin)->get('/admin/eleves')->assertOk()->viewData('eleves');

        $this->assertEquals($this->classe->id, $eleves->first()->inscriptions->first()->classe_id);
    }

    public function test_changement_de_classe_garde_une_seule_inscription_active(): void
    {
        $eleve = $this->eleve('2026A0001');
        $eleve->inscriptions()->update(['statut' => false]);
        $this->inscrire($eleve, $this->autreClasse);

        $this->assertEquals($this->autreClasse->id, $eleve->fresh()->classe_id);
        $this->assertEquals(1, $eleve->inscriptions()->actives()->count());
    }

    public function test_formulaire_eleve_creation_et_modification(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->actingAs($this->admin);
        $this->get(route('admin.eleves.create'))->assertOk()->assertSee('Créer l', false);
        $this->get(route('admin.eleves.index', ['statut' => 1, 'genre' => 'f']))->assertOk()->assertSee('Filtres actifs');

        $this->post(route('admin.eleves.store'), [
            'nom' => 'Nzaba', 'prenom' => 'Léa', 'date_naissance' => '2014-02-03', 'lieu_naissance' => 'Brazzaville',
            'genre' => 'f', 'adresse' => 'Rue 1', 'email' => 'lea@exemple.test', 'classe_inscription_id' => $this->classe->id,
        ])->assertSessionHasNoErrors();
        $eleve = Eleve::query()->where('email', 'lea@exemple.test')->sole();
        $this->assertEquals(1, $eleve->inscriptions()->actives()->count());

        $this->get(route('admin.eleves.edit', $eleve))->assertOk()->assertSee('Élève actif');
        // L'interrupteur envoie 0 quand l'élève est rendu inactif
        $this->put(route('admin.eleves.update', $eleve), [
            'matricule' => $eleve->matricule, 'nom' => 'Nzaba', 'prenom' => 'Léa', 'date_naissance' => '2014-02-03', 'lieu_naissance' => 'Brazzaville',
            'genre' => 'f', 'adresse' => 'Rue 2', 'email' => 'lea@exemple.test', 'statut' => '0', 'update_user' => '0',
        ])->assertSessionHasNoErrors();
        $this->assertFalse((bool) $eleve->fresh()->statut);
        $this->assertSame('Rue 2', $eleve->fresh()->adresse);
    }

    public function test_formulaire_parent_relie_ses_enfants(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $a = $this->eleve('2026A0001');
        $b = $this->eleve('2026N0002', 'N\'Goma', 'Élise');
        $this->actingAs($this->admin);
        $this->get(route('admin.parents.create'))->assertOk()->assertSee('Créer le parent');

        $this->post(route('admin.parents.store'), [
            'nom' => 'Mbemba', 'prenom' => 'Paul', 'genre' => 'm', 'telephone' => '+242 06 000 00 00', 'adresse' => 'Rue 3',
            'statut' => '1', 'eleve_ids' => [$a->id], 'liens_parentaux' => [$a->id => 'pere'],
        ])->assertSessionHasNoErrors();
        $parent = \App\Models\ParentEleve::query()->where('nom', 'Mbemba')->sole();
        $this->assertSame(['pere'], $parent->eleves()->pluck('lien_parental')->all());

        $this->get(route('admin.parents.show', $parent))->assertOk()->assertSee($a->prenom);
        $this->get(route('admin.parents.edit', $parent))->assertOk();
        // Un enfant retiré, un autre ajouté comme tuteur ; le parent devient inactif
        $this->put(route('admin.parents.update', $parent), [
            'nom' => 'Mbemba', 'prenom' => 'Paul', 'genre' => 'm', 'telephone' => '+242 06 000 00 00', 'adresse' => 'Rue 3',
            'statut' => '0', 'eleve_ids' => [$b->id], 'liens_parentaux' => [$b->id => 'tuteur'],
        ])->assertRedirect(route('admin.parents.show', $parent));
        $this->assertSame([$b->id => 'tuteur'], $parent->eleves()->pluck('lien_parental', 'eleves.id')->all());
        $this->assertFalse($parent->fresh()->statut);

        // « Tous » dans le filtre ne doit pas masquer les inactifs
        $this->get(route('admin.parents.index', ['statut' => '']))->assertOk()->assertSee('Mbemba');
        $this->get(route('admin.parents.index', ['statut' => '1']))->assertOk()->assertDontSee('Mbemba');
    }

    public function test_inscription_d_un_nouvel_eleve_avec_un_nouveau_parent(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->actingAs($this->admin);
        $this->get(route('admin.inscriptions.create'))->assertOk()->assertSee('Nouvel élève');

        $this->post(route('admin.inscriptions.store'), [
            'is_new_eleve' => '1', 'nom' => 'Okemba', 'prenom' => 'Jade', 'date_naissance' => '2014-05-06', 'lieu_naissance' => 'Pointe-Noire',
            'genre' => 'f', 'adresse' => 'Rue 4', 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id,
            'date_inscription' => '2026-10-02', 'statut' => '1',
            'is_new_parent' => '1', 'parent_nom' => 'Okemba', 'parent_prenom' => 'Marc', 'parent_genre' => 'm', 'parent_telephone' => '060000000', 'parent_adresse' => 'Rue 4',
        ])->assertRedirect(route('admin.inscriptions.index'))->assertSessionHasNoErrors();

        $eleve = Eleve::query()->where('prenom', 'Jade')->sole();
        $inscription = $eleve->inscriptions()->sole();
        $this->assertTrue($inscription->estActive());
        $this->assertSame(['Marc'], $eleve->parents()->pluck('prenom')->all());

        // Le filtre « actives » reconnaît aussi les statuts « inscrit » et « active »
        $this->get(route('admin.inscriptions.index', ['statut' => '1', 'search' => 'Okemba']))->assertOk()->assertSee('Jade');
        $this->get(route('admin.inscriptions.index', ['statut' => '0', 'search' => 'Okemba']))->assertOk()->assertDontSee('Jade');
        $this->get(route('admin.inscriptions.show', $inscription))->assertOk()->assertSee('Marc');
        $this->get(route('admin.inscriptions.edit', $inscription))->assertOk();

        $this->put(route('admin.inscriptions.update', $inscription), [
            'eleve_id' => $eleve->id, 'classe_id' => $this->autreClasse->id, 'annee_scolaire_id' => $this->annee->id,
            'date_inscription' => '2026-10-02', 'statut' => '1',
        ])->assertRedirect(route('admin.inscriptions.show', $inscription));
        $this->assertSame($this->autreClasse->id, $inscription->fresh()->classe_id);
    }

    public function test_creation_d_une_reinscription(): void
    {
        $eleve = $this->eleve('2026A0001');

        $this->actingAs($this->admin)->post('/admin/reinscriptions', [
            'eleve_id' => $eleve->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id,
            'date_reinscription' => '2026-10-01', 'statut' => 'confirmee',
        ])->assertRedirect(route('admin.reinscriptions.index'))->assertSessionHasNoErrors();

        $reinscription = \App\Models\Reinscription::query()->where('eleve_id', $eleve->id)->sole();
        $this->get(route('admin.reinscriptions.index', ['statut' => 'confirmee']))->assertOk()->assertSee('Filtres actifs');
        $this->get(route('admin.reinscriptions.create'))->assertOk();
        $this->get(route('admin.reinscriptions.show', $reinscription))->assertOk();
        $this->get(route('admin.reinscriptions.edit', $reinscription))->assertOk();
        $this->put(route('admin.reinscriptions.update', $reinscription), [
            'classe_id' => $this->autreClasse->id, 'date_reinscription' => '2026-10-01', 'statut' => 'confirmee',
        ])->assertRedirect(route('admin.reinscriptions.show', $reinscription));
        $this->assertSame($this->autreClasse->id, $reinscription->fresh()->classe_id);
    }

    // ---------- Import et export des notes ----------

    public function test_import_csv_francais(): void
    {
        $a = $this->eleve('2026A0001');
        $b = $this->eleve('2026N0002', 'N\'Goma', 'Élise');

        $csv = mb_convert_encoding("Matricule;Nom;Prénom;Note;Observation\r\n2026A0001;;;35,5;Très bien\r\n;N'Goma;Élise;12;\r\n", 'Windows-1252', 'UTF-8');

        $this->importer($csv)->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(35.5, Note::where('eleve_id', $a->id)->sole()->note);
        $this->assertSame('Très bien', Note::where('eleve_id', $a->id)->sole()->observation);
        $this->assertSame(12.0, Note::where('eleve_id', $b->id)->sole()->note);
    }

    public function test_import_tout_ou_rien(): void
    {
        $this->eleve('2026A0001');
        $this->eleve('2026A0002', 'Horsclasse', 'Jean', false);

        $this->importer("matricule,note\n2026A0001,15\n2026A0002,10\n")->assertSessionHasErrors('fichier');
        $this->importer("matricule,note\n2026A0001,41\n")->assertSessionHasErrors('fichier'); // barème 40
        $this->importer("matricule,note\n2026A0001,abc\n")->assertSessionHasErrors('fichier');
        $this->importer("matricule,note\n2026A0001,10\n2026A0001,12\n")->assertSessionHasErrors('fichier');
        $this->importer("2026A0001,15\n")->assertSessionHasErrors('fichier'); // titres absents

        $this->assertSame(0, Note::count());
    }

    public function test_import_ne_remplace_une_note_que_sur_demande(): void
    {
        $eleve = $this->eleve('2026A0001');
        Note::create(['eleve_id' => $eleve->id, 'evaluation_id' => $this->evaluation->id, 'note' => 20, 'observation' => 'Bien']);

        $this->importer("matricule,note\n2026A0001,30\n")->assertSessionHasNoErrors();
        $this->assertSame(20.0, Note::sole()->note);

        $this->importer("matricule,note\n2026A0001,30\n", ['update_existing' => 1])->assertSessionHasNoErrors();
        $this->assertSame(30.0, Note::sole()->note);
        $this->assertSame('Bien', Note::sole()->observation);
    }

    public function test_le_modele_rempli_se_reimporte(): void
    {
        $eleve = $this->eleve('2026A0001', '=1+1');

        $reponse = $this->actingAs($this->admin)->get('/admin/notes/import/modele?evaluation_id=' . $this->evaluation->id)->assertOk();
        $classeur = \PhpOffice\PhpSpreadsheet\IOFactory::load($reponse->baseResponse->getFile()->getPathname());
        $this->assertSame('=1+1', $classeur->getActiveSheet()->getCell('B2')->getValue());
        $this->assertSame('s', $classeur->getActiveSheet()->getCell('B2')->getDataType());

        $classeur->getActiveSheet()->setCellValue('D2', 25);
        $chemin = tempnam(sys_get_temp_dir(), 'notes') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($classeur))->save($chemin);

        $this->post('/admin/notes/import', [
            'evaluation_id' => $this->evaluation->id,
            'fichier' => new UploadedFile($chemin, 'notes.xlsx', null, null, true),
        ])->assertSessionHasNoErrors();
        unlink($chemin);

        $this->assertSame(25.0, Note::where('eleve_id', $eleve->id)->sole()->note);
    }

    public function test_exports_excel(): void
    {
        Excel::fake();
        $eleve = $this->eleve('2026A0001');
        Note::create(['eleve_id' => $eleve->id, 'evaluation_id' => $this->evaluation->id, 'note' => 30]);

        $this->actingAs($this->admin)->get('/admin/notes/export?' . http_build_query([
            'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id, 'periode' => 'Trimestre 1',
        ]))->assertOk();
        Excel::assertDownloaded('notes-6eme-a-trimestre-1.xlsx', fn ($e) => $e->array()[0][8] === 30.0 && $e->array()[0][10] === 15.0);

        $this->get('/admin/users/export')->assertOk();
        Excel::assertDownloaded('utilisateurs-' . now()->format('Y-m-d') . '.xlsx', fn ($e) => count($e->array()) === User::count());

        $this->get("/admin/evaluations/{$this->evaluation->id}/export")->assertOk();
        Excel::assertDownloaded('notes-devoir-1.xlsx', fn ($e) => $e->array()[0][5] === 15.0);

        $this->actingAs($this->enseignant->user)->get("/enseignant/notes/export/{$this->evaluation->id}")->assertOk();
        Excel::assertDownloaded('notes-devoir-1.xlsx');
    }

    // ---------- Pages réparées ----------

    public function test_toutes_les_classes_d_export_excel_se_telechargent(): void
    {
        $this->eleve('MAT001');

        foreach (['classes/exports/excel', 'eleves/export/excel', 'eleve-parents/export/excel'] as $page) {
            $this->actingAs($this->admin)->get("/admin/$page")->assertOk()->assertDownload();
        }
    }

    public function test_avatar_par_defaut_sans_service_externe(): void
    {
        $eleve = $this->eleve('MAT001', 'Élan', 'Béa');

        $this->assertStringEndsWith('/avatar/BE.png', $eleve->photo_url);
        $this->assertStringEndsWith('/avatar/X.png', \App\Support\Avatar::url(''));

        // Accessible sans connexion : l'application mobile charge les images sans jeton.
        $reponse = $this->get($eleve->photo_url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame([128, 128], array_slice(getimagesizefromstring($reponse->getContent()), 0, 2));
        $this->assertEmpty($reponse->headers->getCookies());
    }

    public function test_pages_reparees(): void
    {
        $eleve = $this->eleve('2026A0001');
        Note::create(['eleve_id' => $eleve->id, 'evaluation_id' => $this->evaluation->id, 'note' => 30]);
        DB::table('emploi_du_temps')->insert([
            'classe_id' => $this->classe->id, 'matiere_id' => $this->evaluation->matiere_id, 'enseignant_id' => $this->enseignant->id,
            'annee_scolaire_id' => $this->annee->id, 'jour' => 2, 'heure_debut' => '08:00:00', 'heure_fin' => '09:00:00', 'salle' => 'B12',
        ]);

        $this->actingAs($this->admin);
        $this->get('/admin/notes/import')->assertOk()->assertSee('Devoir 1');
        $this->get('/admin/evaluations/upcoming')->assertRedirect(route('admin.evaluations.index', ['quand' => 'a_venir']));
        $this->get(route('admin.evaluations.index', ['quand' => 'passees']))->assertOk()->assertSee('Devoir 1');
        $this->get(route('admin.evaluations.index', ['quand' => 'a_venir']))->assertOk()->assertDontSee('Devoir 1');
        $this->get(route('admin.evaluations.create'))->assertOk();
        $this->get(route('admin.evaluations.edit', $this->evaluation))->assertOk();
        $this->get(route('admin.evaluations.show', $this->evaluation))->assertOk()->assertSee('Notes saisies');
        $this->get("/admin/classes/{$this->classe->id}/emplois")->assertOk()->assertSeeInOrder(['Mardi', 'Maths', 'B12']);
        $this->get("/users/{$this->admin->id}/download-photo")->assertRedirect();
        $this->actingAs($this->admin, 'sanctum')->getJson("/api/admin/users/{$this->admin->id}")->assertOk();

        $this->actingAs($this->enseignant->user, 'web');
        $this->get('/enseignant/emploi-du-temps')->assertOk()->assertSeeInOrder(['Mardi', '08:00', 'Maths', 'B12']);
        $this->get('/enseignant/statistiques')->assertOk()->assertSee('15,00');
        $this->get('/enseignant/statistiques?periode=Trimestre+2')->assertOk()->assertSee('Aucune évaluation');
        $this->get('/enseignant/absences/calendrier')->assertOk();
    }

    public function test_pages_de_l_administration_et_des_parents(): void
    {
        $eleve = $this->eleve('2026/A/0001');
        DB::table('absences')->insert(['eleve_id' => $eleve->id, 'matiere_id' => null, 'annee_scolaire_id' => $this->annee->id, 'date_absence' => '2026-11-03', 'heure_debut' => '08:00:00', 'heure_fin' => '09:00:00']);
        $parent = $this->compte('parent');
        $fiche = ParentEleve::create(['user_id' => $parent->id, 'nom' => 'Zed', 'prenom' => 'Zoé', 'genre' => 'f', 'telephone' => '1', 'adresse' => 'x', 'email' => $parent->email, 'statut' => true]);
        $eleve->parents()->attach($fiche->id, ['lien_parental' => 'Mère']);
        DB::table('bulletins')->insert(['eleve_id' => $eleve->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id, 'periode' => 'Trimestre 1', 'moyenne_generale' => 14, 'date_bulletin' => '2026-12-18', 'status' => 'publie']);

        $this->actingAs($this->admin);
        $this->get('/admin/absences')->assertOk()->assertSee('Matière non précisée');

        // Saisie, justification et suppression d'une absence par l'administration
        \Illuminate\Support\Facades\Notification::fake();
        $donnees = ['eleve_id' => $eleve->id, 'matiere_id' => $this->evaluation->matiere_id, 'annee_scolaire_id' => $this->annee->id, 'date_absence' => '2026-11-04', 'heure_debut' => '10:00'];
        $this->post(route('admin.absences.store'), $donnees)->assertRedirect(route('admin.absences.byEleve', $eleve));
        $absence = \App\Models\Absence::query()->where('date_absence', 'like', '2026-11-04%')->sole();
        $this->get(route('admin.absences.show', $absence))->assertRedirect(route('admin.absences.edit', $absence));
        $this->get(route('admin.absences.edit', $absence))->assertOk()->assertSee('value="10:00"', false);
        $this->put(route('admin.absences.update', $absence), $donnees + ['justifiee' => '1', 'motif' => 'Certificat médical'])->assertSessionHasNoErrors();
        $this->assertTrue($absence->fresh()->justifiee);
        $this->get(route('admin.absences.index', ['justifiee' => 'oui']))->assertOk()->assertSee('Certificat médical');
        $this->get(route('admin.absences.byClasse', ['classe_id' => $this->classe->id]))->assertOk()->assertSee($eleve->nom);
        $this->get(route('admin.absences.byEleve', $eleve))->assertOk()->assertSee('Matière non précisée');
        $this->from(route('admin.absences.edit', $absence))->delete(route('admin.absences.destroy', $absence))->assertRedirect(route('admin.absences.byEleve', $eleve));
        $this->assertModelMissing($absence);
        $this->get('/admin/eleve-parents/export/pdf')->assertOk();
        // Les anciens écrans des liens élève-parent renvoient vers les parents, qui gèrent ces liens
        $this->get('/admin/eleve-parents')->assertRedirect(route('admin.parents.index'));
        $this->get('/admin/eleve-parents/create')->assertRedirect(route('admin.parents.index'));
        $this->get(route('admin.parents.index'))->assertSee(route('admin.eleve-parents.export.excel'), false);

        $this->actingAs($parent, 'sanctum')->get("/api/parent/eleve/{$eleve->id}/parcours/{$this->annee->id}/certificat")->assertOk();
        $this->actingAs($parent, 'sanctum')->getJson('/api/parent/enfants')->assertOk()->assertJsonPath('stats.total_enfants', 1);
    }
}
