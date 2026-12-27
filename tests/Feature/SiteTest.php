<?php

namespace Tests\Feature;

use App\Http\Controllers\Site\SiteController;
use App\Mail\NouvelleDemandeDemo;
use App\Models\{DemandeDemo, Formule, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Site de présentation public et demandes de démonstration. */
class SiteTest extends TestCase
{
    use RefreshDatabase;

    private function demande(array $champs = []): array
    {
        return $champs + [
            'nom' => 'Awa Mbemba', 'fonction' => 'Directrice', 'ecole' => 'Collège Les Palmiers',
            'pays' => 'Congo', 'ville' => 'Pointe-Noire', 'effectif' => '200-500',
            'telephone' => '+242 06 000 00 00', 'email' => 'awa@palmiers.test', 'message' => 'Bonjour', 'accord' => '1',
        ];
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['etablissement_id' => null, 'must_change_password' => false])->save();
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_toutes_les_pages_publiques_s_affichent(): void
    {
        foreach (SiteController::PAGES as $nom => $adresse) {
            $this->get(route($nom))->assertOk()
                ->assertSee('<link rel="canonical"', false)
                ->assertSee(route('site.demo'), false)
                ->assertDontSee('name="robots"', false)
                ->assertDontSee(route('login.admin'), false);
        }

        $this->get(route('site.plan'))->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('<loc>' . route('site.tarifs') . '</loc>', false);

        // Pages de connexion : hors des moteurs de recherche
        $this->get('/enseignant/login')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->get('/admin/login')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_contact_affiche_seulement_s_il_est_renseigne(): void
    {
        config(['site.email' => null, 'site.telephone' => null, 'site.whatsapp' => null]);
        $this->get(route('site.demo'))->assertDontSee('wa.me', false)->assertDontSee('mailto:', false)->assertDontSee('tel:', false);

        config(['site.email' => 'contact@gestparc.test', 'site.whatsapp' => '+242 06 111 22 33']);
        $this->get(route('site.demo'))->assertSee('mailto:contact@gestparc.test', false)->assertSee('https://wa.me/242061112233', false);

        // Plusieurs numéros, saisis sans indicatif : affichés et appelables depuis l'étranger
        config(['site.telephone' => '06 705 4207 / 067746860', 'site.whatsapp' => '067746860']);
        $this->get(route('site.accueil'))
            ->assertSee('href="tel:+242067054207"', false)->assertSee('+242 06 705 42 07')
            ->assertSee('href="tel:+242067746860"', false)->assertSee('+242 06 774 68 60')
            ->assertSee('https://wa.me/242067746860', false);
        $this->get(route('site.mentions'))->assertSee('+242 06 705 42 07 · +242 06 774 68 60');
    }

    public function test_tarifs_avec_ou_sans_formule(): void
    {
        $this->get(route('site.tarifs'))->assertOk()->assertSee('Demander un devis');

        Formule::create(['nom' => 'Essentielle', 'prix' => 150000, 'duree_mois' => 12, 'max_eleves' => 300, 'actif' => true]);
        Formule::create(['nom' => 'Ancienne', 'prix' => 99000, 'duree_mois' => 12, 'actif' => false]);

        // Par défaut, le devis sur mesure reste affiché même avec des formules actives
        $this->get(route('site.tarifs'))->assertOk()->assertSee('Demander un devis')->assertDontSee('Essentielle');

        config(['site.prix_publics' => true]);
        $this->get(route('site.tarifs'))->assertOk()
            ->assertSee('Essentielle')->assertSee("150\u{00A0}000\u{00A0}FCFA")->assertSee("Jusqu'à 300 élèves")
            ->assertDontSee('Ancienne')->assertDontSee('Demander un devis');
    }

    public function test_demande_de_demo_enregistree_et_envoyee(): void
    {
        Mail::fake();
        config(['site.email' => 'contact@gestparc.test']);

        $this->post(route('site.demo.envoyer'), $this->demande())
            ->assertRedirect(route('site.demo'))->assertSessionHas('demande_envoyee');

        $demande = DemandeDemo::sole();
        $this->assertSame('Collège Les Palmiers', $demande->ecole);
        $this->assertNull($demande->traitee_le);
        Mail::assertQueued(NouvelleDemandeDemo::class, fn ($m) => $m->hasTo('contact@gestparc.test') && $m->demande->is($demande));

        $this->get(route('site.demo'))->assertSee('Merci, votre demande est envoyée');
    }

    public function test_demande_sans_email_ni_ville_ni_fonction(): void
    {
        Mail::fake();
        config(['site.email' => 'contact@gestparc.test']);

        $champs = $this->demande();
        unset($champs['email'], $champs['ville'], $champs['fonction']);
        $this->post(route('site.demo.envoyer'), $champs)->assertRedirect(route('site.demo'))->assertSessionHasNoErrors();

        $demande = DemandeDemo::sole();
        $this->assertSame('', $demande->email);
        Mail::assertQueued(NouvelleDemandeDemo::class, fn ($m) => $m->hasTo('contact@gestparc.test'));
    }

    public function test_demande_sans_adresse_de_contact_reste_enregistree(): void
    {
        Mail::fake();
        config(['site.email' => null]);

        $this->post(route('site.demo.envoyer'), $this->demande())->assertRedirect(route('site.demo'));

        $this->assertSame(1, DemandeDemo::count());
        Mail::assertNothingQueued();
    }

    public function test_demande_incomplete_ou_robot(): void
    {
        $this->from(route('site.demo'))
            ->post(route('site.demo.envoyer'), $this->demande(['ecole' => '', 'telephone' => 'abc', 'accord' => null]))
            ->assertRedirect(route('site.demo'))
            ->assertSessionHasErrors(['ecole', 'telephone', 'accord']);

        // Un robot remplit le champ invisible : rien n'est enregistré, mais il ne le sait pas
        $this->post(route('site.demo.envoyer'), $this->demande(['site_web' => 'http://spam.test']))
            ->assertRedirect(route('site.demo'))->assertSessionHas('demande_envoyee');

        $this->assertSame(0, DemandeDemo::count());
    }

    public function test_demandes_de_plus_de_trois_ans_supprimees(): void
    {
        $ancienne = DemandeDemo::create($this->demande());
        $ancienne->forceFill(['created_at' => now()->subYears(3)->subDay()])->save();
        $traiteeRecemment = DemandeDemo::create($this->demande());
        $traiteeRecemment->forceFill(['created_at' => now()->subYears(4), 'traitee_le' => now()->subYear()])->save();
        $recente = DemandeDemo::create($this->demande());

        $this->artisan('model:prune', ['--model' => [DemandeDemo::class]])->assertSuccessful();

        $this->assertEqualsCanonicalizing([$traiteeRecemment->id, $recente->id], DemandeDemo::pluck('id')->all());
    }

    public function test_demandes_limitees_par_heure(): void
    {
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('site.demo.envoyer'), $this->demande(['email' => "e$i@ecole.test"]))->assertRedirect();
        }
        $this->post(route('site.demo.envoyer'), $this->demande())->assertStatus(429);

        $this->assertSame(5, DemandeDemo::count());
    }

    public function test_seul_le_super_admin_voit_les_demandes(): void
    {
        $demande = DemandeDemo::create($this->demande());

        $this->get(route('plateforme.demandes'))->assertRedirect();

        Role::firstOrCreate(['name' => 'administrateur', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->forceFill(['must_change_password' => false])->save();
        $admin->assignRole('administrateur');
        $this->actingAs($admin)->get(route('plateforme.demandes'))->assertForbidden();
        $this->patch(route('plateforme.demandes.basculer', $demande))->assertForbidden();

        $this->actingAs($this->superAdmin());
        $this->get(route('plateforme.demandes'))->assertOk()->assertSee('Collège Les Palmiers')->assertSee('À traiter (1)');

        $this->patch(route('plateforme.demandes.basculer', $demande))->assertRedirect();
        $this->assertNotNull($demande->fresh()->traitee_le);

        $this->get(route('plateforme.demandes'))->assertSee('Aucune demande à traiter');
        $this->get(route('plateforme.demandes', ['vue' => 'traitees']))->assertSee('Collège Les Palmiers');
    }
}
