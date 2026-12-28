<?php

namespace Tests\Feature;

use App\Models\{AnneeScolaire, Classe, Eleve, Etablissement, Inscription, User};
use App\Services\CarteScolaireService;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Cartes scolaires recto-verso et vérification par QR code. */
class CarteScolaireTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $ecole;
    private User $admin;
    private AnneeScolaire $annee;
    private Classe $classe;
    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        $this->admin = $this->compte('administrateur');
        $this->actingAs($this->admin);
        $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
        $this->classe = Classe::create(['nom' => '6e A', 'niveau' => '6e', 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]);
    }

    private function compte(string $role, ?Etablissement $ecole = null): User
    {
        return app(EtablissementCourant::class)->pour($ecole ?? $this->ecole, function () use ($role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role);

            return $user->fresh();
        });
    }

    private function eleve(?Classe $classe = null, ?AnneeScolaire $annee = null): Eleve
    {
        $n = ++$this->n;
        $eleve = Eleve::create(['nom' => "Nom$n", 'prenom' => 'Awa', 'genre' => 'f', 'date_naissance' => '2014-03-02', 'lieu_naissance' => 'X', 'adresse' => 'Y', 'matricule' => "C-$n", 'date_inscription' => '2026-09-01', 'statut' => true]);
        Inscription::create(['eleve_id' => $eleve->id, 'classe_id' => ($classe ?? $this->classe)->id, 'annee_scolaire_id' => ($annee ?? $this->annee)->id, 'date_inscription' => '2026-09-05', 'statut' => 'inscrit']);

        return $eleve;
    }

    private function adresse(Eleve $eleve, ?AnneeScolaire $annee = null): string
    {
        return app(CarteScolaireService::class)->adresseVerification($eleve, $annee ?? $this->annee);
    }

    public function test_carte_d_un_eleve_et_d_une_classe_en_pdf(): void
    {
        $eleve = $this->eleve();
        $this->eleve();

        $reponse = $this->get(route('admin.eleves.carte', $eleve))->assertOk();
        $this->assertSame('application/pdf', $reponse->headers->get('content-type'));
        $this->assertStringContainsString('cartes_scolaires_c-1_2026-2027.pdf', (string) $reponse->headers->get('content-disposition'));

        $reponse = $this->get(route('admin.classes.cartes', $this->classe))->assertOk();
        $this->assertSame('application/pdf', $reponse->headers->get('content-type'));

        // Boutons sur la fiche élève et sur la classe
        $this->get(route('admin.eleves.show', $eleve))->assertSee(route('admin.eleves.carte', $eleve), false);
        $this->get(route('admin.classes.show', $this->classe))->assertSee(route('admin.classes.cartes', $this->classe), false);
    }

    public function test_pas_de_carte_sans_inscription_cette_annee(): void
    {
        $eleve = Eleve::create(['nom' => 'Sans', 'prenom' => 'Classe', 'genre' => 'm', 'date_naissance' => '2014-01-01', 'lieu_naissance' => 'X', 'adresse' => 'Y', 'matricule' => 'C-X', 'date_inscription' => '2026-09-01', 'statut' => true]);
        $vide = Classe::create(['nom' => '5e B', 'niveau' => '5e', 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]);

        $this->from(route('admin.eleves.show', $eleve))->get(route('admin.eleves.carte', $eleve))->assertRedirect()->assertSessionHas('error');
        $this->from(route('admin.classes.show', $vide))->get(route('admin.classes.cartes', $vide))->assertRedirect()->assertSessionHas('error');
    }

    public function test_seule_l_administration_genere_les_cartes(): void
    {
        $eleve = $this->eleve();

        foreach (['comptable', 'enseignant'] as $role) {
            $this->actingAs($this->compte($role))->get(route('admin.eleves.carte', $eleve))->assertForbidden();
        }

        // Un administrateur d'une autre école ne voit pas l'élève
        $autre = Etablissement::create(['nom' => 'École B', 'prefixe_matricule' => 'EB']);
        $this->actingAs($this->compte('administrateur', $autre))->get(route('admin.eleves.carte', $eleve))->assertNotFound();
    }

    public function test_verification_de_la_carte_par_le_qr_code(): void
    {
        $eleve = $this->eleve();
        $adresse = $this->adresse($eleve);
        auth()->logout();

        // Carte valable : nom, classe, année et école, rien d'autre
        $this->get($adresse)->assertOk()->assertSee('Carte valable')->assertSee('Awa')->assertSee('6e A')->assertSee('2026-2027')
            ->assertSee($this->ecole->nom)->assertDontSee('C-1')->assertDontSee('02/03/2014')
            ->assertHeader('X-Robots-Tag', 'noindex');

        // Empreinte modifiée, ou recopiée sur un autre élève : refusée
        $faux = substr($adresse, 0, -1) . (str_ends_with($adresse, '0') ? '1' : '0');
        $this->get($faux)->assertOk()->assertSee('Carte non valable')->assertDontSee('Awa');
        $autreEleve = $this->eleve();
        $this->get(str_replace("/carte/{$eleve->id}/", "/carte/{$autreEleve->id}/", $adresse))->assertSee('Carte non valable');

        // Élève désactivé : la carte n'est plus valable
        $eleve->update(['statut' => false]);
        $this->get($adresse)->assertSee('Carte non valable');
    }

    public function test_carte_d_une_annee_passee_expiree(): void
    {
        $ancienne = AnneeScolaire::create(['nom' => '2025-2026', 'date_debut' => '2025-09-01', 'date_fin' => '2026-06-30', 'active' => false]);
        $classe = Classe::create(['nom' => 'CM2 A', 'niveau' => 'CM2', 'capacite' => 30, 'annee_scolaire_id' => $ancienne->id]);
        $eleve = $this->eleve($classe, $ancienne);
        $adresse = $this->adresse($eleve, $ancienne);
        auth()->logout();

        $this->get($adresse)->assertOk()->assertSee('Carte expirée')->assertSee('2025-2026');
    }

    public function test_le_qr_code_est_une_image(): void
    {
        $qr = app(CarteScolaireService::class)->qr('https://exemple.test/carte/1/1/0123456789abcdef');

        $this->assertStringStartsWith('data:image/png;base64,', $qr);
    }
}
