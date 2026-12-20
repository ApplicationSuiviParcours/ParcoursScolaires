<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Formule;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Notification;
use App\Models\User;
use App\Services\AbonnementService;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AbonnementTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $ecole;
    private User $super;
    private User $admin;
    private Formule $formule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-20 10:00:00');

        foreach (['administrateur', 'enseignant', 'super_admin'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        $this->admin = app(EtablissementCourant::class)->pour($this->ecole, fn () => tap(User::factory()->create(['is_active' => true]))->assignRole('administrateur'))->fresh();
        $this->super = User::factory()->create(['is_active' => true]);
        $this->super->forceFill(['etablissement_id' => null])->save();
        $this->super->assignRole('super_admin');
        $this->formule = Formule::create(['nom' => 'Essentielle', 'prix' => 150000, 'duree_mois' => 12, 'max_eleves' => 2]);
    }

    private function abonner(string $debut, array $plus = [])
    {
        return $this->actingAs($this->super)->post(route('plateforme.abonnements.store', $this->ecole), $plus + ['formule_id' => $this->formule->id, 'debut' => $debut, 'montant' => 150000, 'mode' => 'virement']);
    }

    private function etat(): string
    {
        return app(AbonnementService::class)->situation($this->ecole->id)['etat'];
    }

    private function ajouterMatiere(string $code)
    {
        return $this->actingAs($this->admin)->post(route('admin.matieres.store'), ['nom' => "Matière $code", 'coefficient' => 2]);
    }

    public function test_une_ecole_sans_abonnement_reste_libre(): void
    {
        $this->assertSame('libre', $this->etat());
        $this->ajouterMatiere('LIB');
        $this->assertSame(1, Matiere::where('nom', 'Matière LIB')->count());
        $this->get(route('admin.etablissement.edit'))->assertOk()->assertDontSee('Abonnement GEST');
    }

    public function test_cycle_de_vie_complet(): void
    {
        $this->abonner('2026-01-11')->assertSessionHasNoErrors();
        $this->assertSame('2027-01-10', Abonnement::sole()->fin->toDateString());
        $this->assertSame('bientot', $this->etat());
        $this->actingAs($this->admin)->get(route('admin.etablissement.edit'))->assertOk()->assertSee('se termine le 10/01/2027');

        $this->travelTo('2027-01-10 23:00:00');
        $this->assertSame('bientot', $this->etat());
        $this->travelTo('2027-01-25 12:00:00'); // 15e jour de tolérance
        $this->assertSame('tolerance', $this->etat());
        $this->ajouterMatiere('TOL');
        $this->assertSame(1, Matiere::where('nom', 'Matière TOL')->count());

        $this->travelTo('2027-01-26 00:05:00');
        $this->assertSame('expire', $this->etat());
        $this->ajouterMatiere('EXP')->assertSessionHas('error');
        $this->assertSame(0, Matiere::where('nom', 'Matière EXP')->count());
        $this->get(route('admin.matieres.index'))->assertOk()->assertSee('rien ne peut être enregistré');
        $this->post('/logout')->assertRedirect(); // se déconnecter reste possible
        $this->assertGuest();
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/admin/users', [])->assertForbidden()->assertJsonPath('code', 'abonnement_expire');
        $this->getJson('/api/admin/users')->assertOk();

        // Le renouvellement débloque tout de suite
        $this->abonner('2027-01-26')->assertSessionHasNoErrors();
        $this->assertSame('actif', $this->etat());
        $this->ajouterMatiere('REN');
        $this->assertSame(1, Matiere::where('nom', 'Matière REN')->count());
    }

    public function test_renouvellement_anticipe_et_chevauchement(): void
    {
        $this->abonner('2026-01-11');
        $this->abonner('2026-12-01')->assertSessionHasErrorsIn('abonnement', 'debut');
        $this->abonner('2027-01-11')->assertSessionHasNoErrors();
        $s = app(AbonnementService::class)->situation($this->ecole->id);
        $this->assertSame(['actif', '2028-01-10'], [$s['etat'], $s['fin']->toDateString()]);

        $this->patch(route('plateforme.abonnements.annuler', [$this->ecole, Abonnement::orderByDesc('id')->first()]), ['motif' => 'Chèque refusé'])->assertSessionHasNoErrors();
        $this->assertSame('bientot', $this->etat());
        $this->get(route('plateforme.etablissements.show', $this->ecole))->assertOk()->assertSee('Chèque refusé');
        $this->get(route('plateforme.etablissements.index'))->assertOk()->assertSee('Se termine bientôt');
        $this->assertFalse($this->ecole->supprimable());
    }

    public function test_limite_d_eleves(): void
    {
        $this->abonner('2026-12-01');
        $this->actingAs($this->admin);
        $annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
        $classe = Classe::create(['nom' => 'A', 'niveau' => 'CE1', 'capacite' => 30, 'annee_scolaire_id' => $annee->id]);
        $inscrire = function (int $n) use ($annee, $classe) {
            $eleve = Eleve::create(['nom' => "N$n", 'prenom' => 'P', 'genre' => 'm', 'date_naissance' => '2015-01-01', 'lieu_naissance' => 'X', 'adresse' => 'Y', 'matricule' => "T$n", 'date_inscription' => '2026-10-01', 'statut' => true]);

            return Inscription::create(['eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $annee->id, 'date_inscription' => '2026-09-05', 'statut' => 'inscrit']);
        };

        $premiere = $inscrire(1);
        $inscrire(2);
        $this->assertThrows(fn () => $inscrire(3), ValidationException::class, '2 élèves');
        $premiere->update(['date_inscription' => '2026-09-06']); // modifier un inscrit reste possible
        $this->assertSame(2, Inscription::count());
    }

    public function test_rappels(): void
    {
        $this->abonner('2026-01-19'); // fin le 18/01/2027
        $this->artisan('abonnements:rappeler');
        $this->assertSame(0, Notification::count());
        $this->travelTo('2027-01-11 07:30:00');
        $this->artisan('abonnements:rappeler');
        $this->travelTo('2027-01-19 07:30:00');
        $this->artisan('abonnements:rappeler');
        $this->assertSame(2, Notification::query()->where('user_id', $this->admin->id)->count());
    }

    public function test_formules_reservees_au_super_administrateur(): void
    {
        $this->actingAs($this->admin)->get(route('plateforme.formules'))->assertForbidden();
        $this->post(route('plateforme.abonnements.store', $this->ecole), [])->assertForbidden();
        $this->actingAs($this->super)->get(route('plateforme.formules'))->assertOk()->assertSee('Essentielle');
        $this->post(route('plateforme.formules.store'), ['nom' => 'Essentielle', 'prix' => 1, 'duree_mois' => 1])->assertSessionHasErrors('nom');
        $this->post(route('plateforme.formules.store'), ['nom' => 'Illimitée', 'prix' => 400000, 'duree_mois' => 12, 'max_eleves' => '', 'actif' => 1])->assertSessionHasNoErrors();

        // Changer une formule ne change pas un abonnement déjà vendu
        $this->abonner('2026-12-01');
        $this->put(route('plateforme.formules.update', $this->formule), ['nom' => 'Essentielle', 'prix' => 1, 'duree_mois' => 1, 'max_eleves' => 1, 'actif' => 0])->assertSessionHasNoErrors();
        $this->assertSame([2, 150000], [Abonnement::sole()->max_eleves, Abonnement::sole()->montant]);
    }
}
