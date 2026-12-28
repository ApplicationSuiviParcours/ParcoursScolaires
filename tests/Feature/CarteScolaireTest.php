<?php

namespace Tests\Feature;

use App\Models\{AnneeScolaire, Classe, Eleve, Etablissement, Inscription, User};
use App\Services\CarteScolaireService;
use App\Support\EtablissementCourant;
use App\Support\FondCarte;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_chaque_modele_donne_un_pdf_avec_photo_ronde(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $eleve = $this->eleve();
        $eleve->update(['photo' => UploadedFile::fake()->image('p.jpg', 300, 400)->store('eleves', 'public')]);
        foreach (range(1, 9) as $i) {
            $this->eleve();
        }

        foreach (array_keys(FondCarte::MODELES) as $modele) {
            $this->ecole->update(['carte_modele' => $modele, 'carte_couleur' => '#b91c1c']);
            $reponse = $this->get(route('admin.classes.cartes', $this->classe))->assertOk();
            $this->assertSame('application/pdf', $reponse->headers->get('content-type'), $modele);
            // 10 élèves : 2 planches (rectos + versos), à 9 cartes (vertical) ou 8 (horizontal) par feuille
            $this->assertStringContainsString('/Count 4', $reponse->getContent(), $modele);

            // Imprimante de cartes : une page par face, au format exact de la carte (en points)
            $reponse = $this->get(route('admin.classes.cartes', $this->classe) . '?format=imprimante')->assertOk();
            $this->assertStringContainsString('/Count 20', $reponse->getContent(), $modele);
            $this->assertMatchesRegularExpression(FondCarte::vertical($modele) ? '/MediaBox \[0\.0+ 0\.0+ 153\.07\d* 242\.64\d*\]/' : '/MediaBox \[0\.0+ 0\.0+ 242\.64\d* 153\.07\d*\]/', $reponse->getContent(), $modele);
        }

        // Format inconnu : la feuille A4
        $this->assertStringContainsString('/Count 4', $this->get(route('admin.classes.cartes', $this->classe) . '?format=autre')->getContent());
        $this->get(route('admin.classes.show', $this->classe))->assertSee('format=imprimante', false);

        // Les fonds sont gardés en cache, un par face et par couleur
        $this->assertCount(8, Storage::disk('local')->files('cartes/fonds'));
    }

    public function test_photo_ronde_transparente_autour_du_cercle(): void
    {
        Storage::fake('public');
        $chemin = UploadedFile::fake()->image('p.jpg', 300, 400)->store('eleves', 'public');

        $png = app(CarteScolaireService::class)->photoRonde($chemin);
        $image = imagecreatefromstring(base64_decode(substr($png, strlen('data:image/png;base64,'))));

        $this->assertSame(127, (imagecolorat($image, 2, 2) >> 24) & 0x7F, 'coin transparent');
        $this->assertSame(0, (imagecolorat($image, 180, 180) >> 24) & 0x7F, 'centre opaque');
        $this->assertNull(app(CarteScolaireService::class)->photoRonde('eleves/absente.jpg'));
    }

    public function test_choix_du_modele_et_des_couleurs(): void
    {
        $this->get(route('admin.etablissement.edit'))->assertOk()->assertSee('Carte scolaire')->assertSee('etablissement\\/carte\\/apercu', false);

        $this->put(route('admin.etablissement.carte'), ['carte_modele' => 'vagues', 'carte_couleur' => '#B91C1C', 'carte_couleur2' => '#0f766e'])
            ->assertRedirect(route('admin.etablissement.edit') . '#carte');
        $this->ecole->refresh();
        $this->assertSame('vagues', $this->ecole->carteModele());
        $this->assertSame(['#b91c1c', '#0f766e'], $this->ecole->carteCouleurs());

        // Couleurs laissées à leur valeur par défaut : elles suivront la couleur de l'école
        $defaut = strtolower($this->ecole->couleurPrincipale());
        $this->put(route('admin.etablissement.carte'), ['carte_modele' => 'fluide', 'carte_couleur' => $defaut, 'carte_couleur2' => FondCarte::accentPar($defaut)]);
        $this->ecole->refresh();
        $this->assertNull($this->ecole->carte_couleur);
        $this->assertNull($this->ecole->carte_couleur2);

        $this->put(route('admin.etablissement.carte'), ['carte_modele' => 'inconnu', 'carte_couleur' => 'rouge', 'carte_couleur2' => '#000000'])
            ->assertSessionHasErrorsIn('carte', ['carte_modele', 'carte_couleur']);
        $this->assertSame('fluide', $this->ecole->refresh()->carteModele());
    }

    public function test_apercu_d_une_carte_fictive(): void
    {
        $this->get(route('admin.etablissement.carte.apercu', ['modele' => 'courbe', 'c1' => '#b91c1c', 'c2' => 'pas-une-couleur']))
            ->assertOk()->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSee('Exemple fictif')->assertSee('#b91c1c')->assertSee('data:image/png;base64,', false);

        // Modèle inconnu : celui de l'école
        $this->get(route('admin.etablissement.carte.apercu', ['modele' => '../x']))->assertOk()->assertSee('Exemple fictif');

        $this->actingAs($this->compte('enseignant'));
        $this->get(route('admin.etablissement.carte.apercu'))->assertForbidden();
        $this->put(route('admin.etablissement.carte'), ['carte_modele' => 'vagues', 'carte_couleur' => '#000000', 'carte_couleur2' => '#000000'])->assertForbidden();
    }

    public function test_le_nom_long_est_reduit_pour_tenir_sur_une_ligne(): void
    {
        $court = \App\Support\TexteCarte::taille('Lycée Bilingue', 46, 6.6);
        $long = \App\Support\TexteCarte::taille('Complexe Scolaire Privé International Les Lauréats', 46, 6.6);

        $this->assertSame(6.6, $court);
        $this->assertLessThan($court, $long);
        $this->assertGreaterThanOrEqual(4.8, $long);
    }

    public function test_carte_declaree_perdue(): void
    {
        $eleve = $this->eleve();
        $ancienne = $this->adresse($eleve);
        $this->assertMatchesRegularExpression('#/carte/\d+/\d+/[0-9a-f]{16}$#', $ancienne, 'la première carte n\'a pas de numéro');

        $this->get(route('admin.eleves.show', $eleve))->assertSee(route('admin.eleves.carte.perdue', $eleve), false);
        $this->post(route('admin.eleves.carte.perdue', $eleve))->assertRedirect()->assertSessionHas('success');

        $nouvelle = $this->adresse($eleve);
        $this->assertStringEndsWith('/2', $nouvelle);
        $this->assertDatabaseHas('cartes_perdues', ['eleve_id' => $eleve->id, 'annee_scolaire_id' => $this->annee->id, 'numero' => 1, 'declaree_par' => $this->admin->id]);
        $this->assertDatabaseHas('journal_actions', ['action' => 'carte_perdue', 'objet' => 'Carte scolaire']);

        // La carte du choix des élèves indique le nouveau numéro
        $this->get(route('admin.classes.cartes.choix', $this->classe))->assertOk()->assertSee('Carte n° 2');

        auth()->logout();
        $this->get($ancienne)->assertOk()->assertSee('Carte déclarée perdue')->assertSee('Awa');
        $this->get($nouvelle)->assertOk()->assertSee('Carte valable');

        // Un numéro ajouté à la main sur l'ancienne empreinte est refusé
        $this->get($ancienne . '/3')->assertSee('Carte non valable');
        $this->get(substr($nouvelle, 0, -1) . '1')->assertSee('Carte non valable');

        // Deuxième perte : la carte n° 2 n'est plus valable à son tour
        $this->actingAs($this->admin)->post(route('admin.eleves.carte.perdue', $eleve));
        auth()->logout();
        $this->get($nouvelle)->assertSee('Carte déclarée perdue');
        $this->assertStringEndsWith('/3', $this->adresse($eleve));
    }

    public function test_seule_l_administration_declare_une_carte_perdue(): void
    {
        $eleve = $this->eleve();
        $this->actingAs($this->compte('enseignant'));
        $this->post(route('admin.eleves.carte.perdue', $eleve))->assertForbidden();
        $this->get(route('admin.classes.cartes.choix', $this->classe))->assertForbidden();
        $this->assertDatabaseCount('cartes_perdues', 0);

        // Élève d'une autre école : introuvable
        $autre = Etablissement::create(['nom' => 'Autre école', 'prefixe_matricule' => 'AE']);
        $this->actingAs($this->compte('administrateur', $autre));
        $this->post(route('admin.eleves.carte.perdue', $eleve))->assertNotFound();
    }

    public function test_choix_des_eleves_a_imprimer(): void
    {
        $a = $this->eleve();
        $b = $this->eleve();
        $this->eleve();
        $ailleurs = $this->eleve(Classe::create(['nom' => '6e B', 'niveau' => '6e', 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]));

        $this->get(route('admin.classes.cartes.choix', $this->classe))->assertOk()
            ->assertSee($a->matricule)->assertSee($b->matricule)->assertDontSee($ailleurs->matricule)
            ->assertSee('Imprimante de cartes');

        // Deux élèves cochés : une planche (recto + verso) ; en imprimante, 4 pages
        $reponse = $this->get(route('admin.classes.cartes', ['classe' => $this->classe, 'eleves' => [$a->id, $b->id]]))->assertOk();
        $this->assertStringContainsString('/Count 2', $reponse->getContent());
        $reponse = $this->get(route('admin.classes.cartes', ['classe' => $this->classe, 'eleves' => [$a->id, $b->id], 'format' => 'imprimante']))->assertOk();
        $this->assertStringContainsString('/Count 4', $reponse->getContent());

        // Un élève d'une autre classe est ignoré ; sans élève valable, retour au choix
        $this->get(route('admin.classes.cartes', ['classe' => $this->classe, 'eleves' => [$ailleurs->id]]))
            ->assertRedirect(route('admin.classes.cartes.choix', $this->classe))->assertSessionHas('error');
    }

    private function eleveAvecCompte(): array
    {
        $eleve = $this->eleve();
        $user = $this->compte('eleve');
        $user->update(['password' => 'mot-de-passe-eleve']);
        $eleve->update(['user_id' => $user->id]);

        return [$eleve, $user];
    }

    public function test_connexion_mobile_avec_la_carte_seule(): void
    {
        [$eleve, $user] = $this->eleveAvecCompte();
        $carte = $this->adresse($eleve);
        auth()->logout();

        // Le scan dit à qui est la carte, sans rien de plus que ce qui y est imprimé
        $this->postJson('/api/carte/identifier', ['carte' => $carte])->assertOk()
            ->assertJson(['eleve' => ['prenom' => 'Awa', 'nom' => 'NOM1', 'classe' => '6e A'], 'ecole' => $this->ecole->nom])
            ->assertJsonMissingPath('token')->assertJsonMissingPath('eleve.matricule');

        // La carte suffit, sans mot de passe, mais seulement dans l'application des élèves
        $reponse = $this->postJson('/api/login', ['role' => 'eleve', 'carte' => $carte])->assertOk();
        $this->assertNotEmpty($reponse->json('token'));
        $this->assertSame($user->id, $reponse->json('user.id'));
        $this->assertStringContainsString("GEST'PARC Élèves", $this->postJson('/api/login', ['role' => 'parent', 'carte' => $carte])->json('errors.carte.0'));

        // Sans la carte : le matricule ET la date de naissance, jamais le matricule seul
        $this->postJson('/api/login', ['role' => 'eleve', 'matricule' => 'C-1'])->assertJsonValidationErrors('date_naissance');
        $this->postJson('/api/login', ['role' => 'eleve', 'matricule' => 'C-1', 'date_naissance' => '2014-03-03'])->assertJsonValidationErrors('matricule');
        $this->postJson('/api/login', ['role' => 'eleve', 'matricule' => 'C-1', 'date_naissance' => '2014-03-02'])->assertOk();
        // Le mot de passe n'ouvre plus rien pour un élève
        $this->postJson('/api/login', ['role' => 'eleve', 'matricule' => 'C-1', 'date_naissance' => '2014-03-02', 'password' => 'faux'])->assertOk();
        $this->postJson('/api/login', ['role' => 'parent', 'telephone' => 'C-1', 'password' => 'mot-de-passe-eleve'])->assertJsonValidationErrors('telephone');
    }

    public function test_carte_perdue_expiree_ou_fausse_ne_connecte_pas(): void
    {
        [$eleve] = $this->eleveAvecCompte();
        $carte = $this->adresse($eleve);
        $sansCompte = $this->adresse($this->eleve());

        $this->post(route('admin.eleves.carte.perdue', $eleve));
        auth()->logout();

        foreach (['identifier' => '/api/carte/identifier', 'login' => '/api/login'] as $route) {
            $this->postJson($route, ['role' => 'eleve', 'carte' => $carte])->assertJsonValidationErrors('carte');
            $this->postJson($route, ['role' => 'eleve', 'carte' => substr($carte, 0, -1) . (str_ends_with($carte, '0') ? '1' : '0')])->assertJsonValidationErrors('carte');
            $this->postJson($route, ['role' => 'eleve', 'carte' => 'https://exemple.test/autre-chose'])->assertJsonValidationErrors('carte');
            $this->postJson($route, ['role' => 'eleve', 'carte' => $sansCompte])->assertJsonValidationErrors('carte');
        }
        $this->assertStringContainsString('perdue', $this->postJson('/api/carte/identifier', ['carte' => $carte])->json('errors.carte.0'));

        // La nouvelle carte, elle, fonctionne
        $nouvelle = $this->adresse($eleve->fresh());
        $this->postJson('/api/login', ['role' => 'eleve', 'carte' => $nouvelle])->assertOk();
    }

    public function test_trop_d_essais_de_date_de_naissance(): void
    {
        $this->eleveAvecCompte();
        auth()->logout();

        foreach (range(1, 5) as $jour) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$jour"])
                ->postJson('/api/login', ['role' => 'eleve', 'matricule' => 'C-1', 'date_naissance' => "2014-01-0$jour"])->assertJsonValidationErrors('matricule');
        }
        // Bloqué pour ce matricule, même depuis un autre appareil et avec la bonne date
        $this->assertStringContainsString('Trop de tentatives', $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
            ->postJson('/api/login', ['role' => 'eleve', 'matricule' => 'C-1', 'date_naissance' => '2014-03-02'])->json('errors.matricule.0'));
    }
}
