<?php

namespace Tests\Feature;

use App\Models\{AnneeScolaire, Bulletin, Classe, Eleve, Etablissement, Inscription, JournalAction, ParcoursAnterieur, ParentEleve, Reinscription, User};
use App\Services\ParcoursService;
use App\Support\Cycle;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ParcoursTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $ecole;
    private User $admin;
    private AnneeScolaire $passee;
    private AnneeScolaire $active;
    private AnneeScolaire $suivante;
    private Classe $cm2;
    private Classe $cm2b;
    private Classe $sixieme;
    private Eleve $eleve;
    private User $compteEleve;
    private User $compteParent;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable', 'super_admin'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        $this->admin = $this->compte('administrateur');
        $this->actingAs($this->admin);

        $this->passee = AnneeScolaire::create(['nom' => '2025-2026', 'date_debut' => '2025-09-01', 'date_fin' => '2026-06-30', 'active' => false]);
        $this->active = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
        $this->suivante = AnneeScolaire::create(['nom' => '2027-2028', 'date_debut' => '2027-09-01', 'date_fin' => '2028-06-30', 'active' => false]);
        $this->cm2 = Classe::create(['nom' => 'CM2 A', 'niveau' => 'CM2', 'capacite' => 30, 'annee_scolaire_id' => $this->passee->id]);
        $this->cm2b = Classe::create(['nom' => 'CM2 B', 'niveau' => 'CM2', 'capacite' => 30, 'annee_scolaire_id' => $this->passee->id]);
        $this->sixieme = Classe::create(['nom' => '6ème A', 'niveau' => '6ème', 'capacite' => 30, 'annee_scolaire_id' => $this->suivante->id]);

        $this->compteEleve = $this->compte('eleve');
        $this->eleve = Eleve::create([
            'user_id' => $this->compteEleve->id, 'matricule' => 'ELV-1', 'nom' => 'Nkouka', 'prenom' => 'Awa',
            'date_naissance' => '2014-01-01', 'lieu_naissance' => 'Brazzaville', 'genre' => 'f', 'adresse' => 'x',
            'date_inscription' => '2025-09-05', 'statut' => true,
        ]);

        // Année passée : changement de classe en cours d'année (CM2 B → CM2 A), une seule étape attendue
        $this->inscrire($this->cm2b, $this->passee, '0');
        $this->inscrire($this->cm2, $this->passee, 'inscrit');
        foreach (['Trimestre 1' => 9, 'Trimestre 2' => 11, 'Trimestre 3' => 13] as $periode => $moyenne) {
            Bulletin::create(['eleve_id' => $this->eleve->id, 'classe_id' => $this->cm2->id, 'annee_scolaire_id' => $this->passee->id,
                'periode' => $periode, 'moyenne_generale' => $moyenne, 'rang' => 3, 'effectif_classe' => 25, 'date_bulletin' => '2026-06-01', 'status' => 'publie']);
        }

        $this->compteParent = $this->compte('parent');
        $parent = ParentEleve::create(['nom' => 'Mabiala', 'prenom' => 'Paul', 'genre' => 'm', 'telephone' => '060000000', 'adresse' => 'x', 'statut' => true, 'email' => $this->compteParent->email, 'user_id' => $this->compteParent->id]);
        $this->eleve->parents()->attach($parent->id, ['lien_parental' => 'Père']);
    }

    private function compte(string $role, ?Etablissement $ecole = null): User
    {
        return app(EtablissementCourant::class)->pour($ecole ?? Etablissement::query()->orderBy('id')->first(), function () use ($role) {
            $user = User::factory()->create();
            $user->forceFill(['is_active' => true, 'must_change_password' => false])->save();
            $user->assignRole($role);

            return $user->fresh();
        });
    }

    private function inscrire(Classe $classe, AnneeScolaire $annee, string $statut): Inscription
    {
        return Inscription::create(['eleve_id' => $this->eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $annee->id,
            'date_inscription' => $annee->date_debut, 'statut' => $statut]);
    }

    private function decider(string $decision, ?string $motif = null)
    {
        $inscription = Inscription::where('classe_id', $this->cm2->id)->sole();

        return $this->actingAs($this->admin)->post(route('admin.decisions.store'), [
            'classe_id' => $this->cm2->id, 'annee_scolaire_id' => $this->passee->id,
            'decisions' => [$inscription->id => ['decision' => $decision, 'motif' => $motif]],
        ]);
    }

    public function test_le_cycle_est_reconnu_d_apres_le_niveau(): void
    {
        $attendus = ['PS' => 'Maternelle', 'GS B' => 'Maternelle', 'CE1' => 'Primaire', 'CM2 A' => 'Primaire', '6ème A' => 'Collège',
            '3e' => 'Collège', 'Seconde C' => 'Lycée', '2nde A' => 'Lycée', 'Première D' => 'Lycée', '1ère' => 'Lycée', 'Tle A4' => 'Lycée'];

        foreach ($attendus as $niveau => $cycle) {
            $this->assertSame($cycle, Cycle::de($niveau), $niveau);
        }
        $this->assertNull(Cycle::de('Classe X'));
    }

    public function test_une_etape_par_annee_avec_moyenne_et_seuil_de_l_ecole(): void
    {
        $p = app(ParcoursService::class)->pour($this->eleve);

        $this->assertCount(1, $p['etapes']);
        $etape = $p['etapes']->first();
        $this->assertSame('CM2 A', $etape['classe']);
        $this->assertSame('Primaire', $etape['cycle']);
        $this->assertEquals(11.0, $etape['moyenne']);
        $this->assertSame('admis', $etape['proposition']);
        $this->assertSame('Moyenne suffisante', $etape['decision_libelle']);
        $this->assertTrue($etape['certificat']);
        $this->assertEquals(13.0, $etape['periodes']['Trimestre 3']['moyenne']);

        // Seuil de l'école à 12/20 : plus de certificat sans décision
        $this->ecole->forceFill(['seuil_passage' => 12])->save();
        $etape = app(ParcoursService::class)->pour($this->eleve->fresh())['etapes']->first();
        $this->assertSame('Moyenne insuffisante', $etape['decision_libelle']);
        $this->assertFalse($etape['certificat']);
        $this->get(route('admin.eleves.certificat', ['eleve' => $this->eleve->id, 'annee_scolaire_id' => $this->passee->id]))->assertSessionHas('error');
    }

    public function test_la_decision_validee_commande_le_certificat_et_le_journal(): void
    {
        $this->get(route('admin.decisions.index', ['annee_scolaire_id' => $this->passee->id, 'classe_id' => $this->cm2->id]))
            ->assertOk()->assertSee('Nkouka')->assertSee('11.00/20');
        // L'élève a quitté CM2 B en cours d'année : il n'y figure pas
        $this->get(route('admin.decisions.index', ['annee_scolaire_id' => $this->passee->id, 'classe_id' => $this->cm2b->id]))
            ->assertOk()->assertDontSee('Nkouka');

        $this->decider('redouble', 'Conseil de classe')->assertSessionHas('success');
        $inscription = Inscription::where('classe_id', $this->cm2->id)->sole();
        $this->assertSame(['redouble', 'Conseil de classe', $this->admin->id], [$inscription->decision, $inscription->decision_motif, $inscription->decision_par]);
        $this->assertStringContainsString('aucune → Redouble (Conseil de classe)', JournalAction::where('action', 'decision')->sole()->description);

        $certificat = route('admin.eleves.certificat', ['eleve' => $this->eleve->id, 'annee_scolaire_id' => $this->passee->id]);
        $this->get($certificat)->assertSessionHas('error');

        $this->decider('admis')->assertSessionHas('success');
        $this->get($certificat)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame(2, JournalAction::where('action', 'decision')->count());

        // Sans changement : pas de nouvelle ligne de journal
        $this->decider('admis');
        $this->assertSame(2, JournalAction::where('action', 'decision')->count());
    }

    public function test_la_decision_guide_la_reinscription(): void
    {
        $reinscrire = fn () => $this->actingAs($this->admin)->post('/admin/reinscriptions', [
            'eleve_id' => $this->eleve->id, 'classe_id' => $this->sixieme->id, 'annee_scolaire_id' => $this->suivante->id,
            'date_reinscription' => '2027-09-01', 'statut' => 'en_attente',
        ]);

        $this->decider('exclu');
        $reinscrire()->assertSessionHasErrors(['eleve_id' => "Réinscription impossible : décision de fin d'année « Exclu » (2025-2026). Modifiez d'abord la décision si elle est erronée."]);
        $this->assertSame(0, Reinscription::count());

        $this->decider('redouble');
        $reinscrire()->assertSessionHasNoErrors();
        $this->assertTrue(Reinscription::sole()->est_redoublant);
    }

    public function test_annees_faites_ailleurs_dans_le_parcours_et_le_livret(): void
    {
        $this->post(route('admin.eleves.anterieurs.store', $this->eleve), [
            'annee' => '2024-2025', 'ecole' => 'École Saint-Pierre', 'ville' => 'Pointe-Noire', 'classe' => 'CM1', 'moyenne' => 14.5, 'decision' => 'admis',
        ])->assertRedirect(route('admin.eleves.parcours', $this->eleve));
        $this->post(route('admin.eleves.anterieurs.store', $this->eleve), ['annee' => 'hier', 'ecole' => 'x', 'classe' => 'y'])->assertSessionHasErrors('annee');

        $p = app(ParcoursService::class)->pour($this->eleve);
        $this->assertSame(['2025-2026', '2024-2025'], $p['etapes']->pluck('annee')->all());
        $this->assertSame(['École Saint-Pierre', false], [$p['etapes'][1]['ecole'], $p['etapes'][1]['interne']]);
        $this->assertSame(2, $p['stats']['nombre_annees']);
        $this->assertEquals(11.0, $p['stats']['moyenne_globale']); // les années d'ailleurs ne comptent pas

        $this->get(route('admin.eleves.parcours', $this->eleve))->assertOk()->assertSee('École Saint-Pierre')->assertSee('Autre établissement');
        $this->get(route('admin.eleves.livret', $this->eleve))->assertOk()->assertHeader('content-type', 'application/pdf');

        // Une autre école ne peut pas y toucher
        $autre = Etablissement::create(['nom' => 'Autre école', 'prefixe_matricule' => 'AUT']);
        $adminAutre = $this->compte('administrateur', $autre);
        $anterieur = ParcoursAnterieur::sole();
        $this->actingAs($adminAutre)->delete(route('admin.eleves.anterieurs.destroy', [$this->eleve, $anterieur->id]))->assertNotFound();

        $this->actingAs($this->admin)->delete(route('admin.eleves.anterieurs.destroy', [$this->eleve, $anterieur->id]))->assertRedirect();
        $this->assertSame(0, ParcoursAnterieur::count());
    }

    public function test_le_site_est_ferme_aux_eleves_et_parents_qui_utilisent_le_mobile(): void
    {
        $this->decider('admis', 'Félicitations');

        // Connexion refusée sur le site, avec le chemin vers l'application
        $this->app['auth']->forgetGuards();
        $this->post('/login', ['credential' => 'ELV-1', 'password' => 'password', 'role' => 'user'])
            ->assertSessionHasErrors(['credential' => \App\Http\Middleware\ReserverWebAuPersonnel::MESSAGE]);
        $this->assertGuest();

        // Une session déjà ouverte est fermée et dirigée vers l'application
        foreach ([$this->compteEleve, $this->compteParent] as $compte) {
            $this->actingAs($compte)->get('/dashboard')->assertRedirect(route('application-mobile'));
            $this->assertGuest();
        }
        $this->get(route('application-mobile'))->assertOk()->assertSee('La scolarité dans votre poche')->assertSee("utilisez l'application mobile");

        // Le personnel garde le site
        $this->actingAs($this->admin)->get(route('admin.eleves.parcours', $this->eleve))->assertOk()->assertSee('Félicitations');

        // Dans l'application : parcours, livret et certificat
        Sanctum::actingAs($this->compteEleve);
        $this->getJson('/api/eleve/parcours')->assertOk()->assertJsonPath('historique.0.decision_motif', 'Félicitations');
        $this->get('/api/eleve/parcours/livret')->assertOk()->assertHeader('content-type', 'application/pdf');
        Sanctum::actingAs($this->compteParent);
        $this->get("/api/parent/eleve/{$this->eleve->id}/parcours/{$this->passee->id}/certificat")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_api_mobile_garde_les_anciennes_cles_et_ajoute_la_decision(): void
    {
        $this->decider('admis');

        Sanctum::actingAs($this->compteEleve);
        $this->getJson('/api/eleve/parcours')->assertOk()
            ->assertJsonPath('stats.nombre_annees', 1)
            ->assertJsonPath('historique.0.moyenne_annuelle', 11)
            ->assertJsonPath('historique.0.trimestres.Trimestre 2.moyenne', 11)
            ->assertJsonPath('historique.0.decision', 'admis')
            ->assertJsonPath('historique.0.decision_libelle', 'Admis en classe supérieure')
            ->assertJsonPath('historique.0.certificat_disponible', true)
            ->assertJsonPath('seuil', 10);
        $this->get('/api/eleve/parcours/livret')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/api/eleve/parcours/{$this->passee->id}/certificat")->assertOk();

        Sanctum::actingAs($this->compteParent);
        $this->getJson("/api/parent/eleve/{$this->eleve->id}/parcours")->assertOk()
            ->assertJsonPath('livret_url', url("/api/parent/eleve/{$this->eleve->id}/parcours/livret"));
        $this->get("/api/parent/eleve/{$this->eleve->id}/parcours/livret")->assertOk();

        $this->decider('redouble');
        Sanctum::actingAs($this->compteParent);
        $this->getJson("/api/parent/eleve/{$this->eleve->id}/parcours/{$this->passee->id}/certificat")->assertStatus(400);
    }
}
