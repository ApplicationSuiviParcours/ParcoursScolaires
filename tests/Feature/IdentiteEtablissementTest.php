<?php

namespace Tests\Feature;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Etablissement;
use App\Models\User;
use App\Support\EtablissementCourant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IdentiteEtablissementTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $ecole;
    private Etablissement $autre;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');

        foreach (['administrateur', 'enseignant', 'eleve', 'parent'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        $this->autre = Etablissement::create(['nom' => 'Autre École', 'prefixe_matricule' => 'AUT']);
        $this->admin = $this->compte('administrateur', $this->ecole);
    }

    private function compte(string $role, Etablissement $etablissement): User
    {
        return app(EtablissementCourant::class)->pour($etablissement, function () use ($role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            return $user->fresh();
        });
    }

    private function identite(array $plus = []): array
    {
        return $plus + ['nom' => 'Collège Les Palmiers', 'type' => 'college', 'ville' => 'Dolisie', 'devise' => 'Travail et rigueur'];
    }

    public function test_une_installation_neuve_ne_recoit_aucune_identite_preremplie(): void
    {
        $this->assertSame('Établissement principal', $this->ecole->nom);
        $this->assertNull($this->ecole->telephone);
    }

    public function test_l_administrateur_modifie_son_ecole_et_ses_images(): void
    {
        $this->actingAs($this->admin)->get(route('admin.etablissement.edit'))->assertOk()->assertSee('Mon établissement');

        $this->put(route('admin.etablissement.update'), $this->identite([
            'logo' => UploadedFile::fake()->image('logo.jpg', 1500, 800),
            'signature' => UploadedFile::fake()->image('signature.png', 300, 100),
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $this->ecole->refresh();
        $this->assertSame('Collège Les Palmiers', $this->ecole->nom);
        $this->assertNull($this->ecole->cachet);
        Storage::disk('local')->assertExists([$this->ecole->logo, $this->ecole->signature]);
        $this->assertSame([], Storage::disk('public')->allFiles(), 'La signature ne doit jamais être publique.');

        // Réduite et convertie en PNG
        [$largeur, $hauteur, $type] = getimagesizefromstring(Storage::disk('local')->get($this->ecole->logo));
        $this->assertSame([600, 320, IMAGETYPE_PNG], [$largeur, $hauteur, $type]);
        $this->assertStringStartsWith('data:image/png;base64,', $this->ecole->image('logo'));
        $this->assertArrayNotHasKey('signature', $this->ecole->toArray());
    }

    public function test_remplacer_ou_retirer_une_image_supprime_l_ancien_fichier(): void
    {
        $this->actingAs($this->admin)->put(route('admin.etablissement.update'), $this->identite(['logo' => UploadedFile::fake()->image('a.png')]));
        $premier = $this->ecole->refresh()->logo;

        // Sans nouvelle image, la précédente est conservée
        $this->put(route('admin.etablissement.update'), $this->identite());
        $this->assertSame($premier, $this->ecole->refresh()->logo);

        $this->put(route('admin.etablissement.update'), $this->identite(['logo' => UploadedFile::fake()->image('b.png')]));
        $second = $this->ecole->refresh()->logo;
        $this->assertNotSame($premier, $second);
        Storage::disk('local')->assertMissing($premier);

        $this->put(route('admin.etablissement.update'), $this->identite(['retirer_logo' => 1]));
        $this->assertNull($this->ecole->refresh()->logo);
        Storage::disk('local')->assertMissing($second);
    }

    public function test_la_couleur_de_l_ecole_colore_l_interface_et_son_logo_reste_prive(): void
    {
        $this->actingAs($this->admin)->put(route('admin.etablissement.update'), $this->identite(['couleur' => 'rouge']))
            ->assertSessionHasErrors('couleur');

        $this->put(route('admin.etablissement.update'), $this->identite(['couleur' => '#0F766E', 'logo' => UploadedFile::fake()->image('logo.png')]))
            ->assertSessionHasNoErrors();
        $this->assertSame('#0f766e', $this->ecole->refresh()->couleurPrincipale());

        // Les nuances de la couleur sont posées dans chaque page
        $this->get(route('admin.etablissement.edit'))->assertOk()
            ->assertSee(\App\Support\Palette::css('#0f766e'), false)
            ->assertSee(route('etablissement.logo'), false);

        $this->get(route('etablissement.logo'))->assertOk();
        auth()->logout();
        $this->get(route('etablissement.logo'))->assertRedirect();
    }

    public function test_fichiers_refuses(): void
    {
        $this->actingAs($this->admin);

        foreach ([
            UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml'),
            UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;'),
            UploadedFile::fake()->image('logo.png', 3500, 10),
            UploadedFile::fake()->create('logo.png', 3000, 'image/png'),
        ] as $fichier) {
            $this->put(route('admin.etablissement.update'), $this->identite(['logo' => $fichier]))->assertSessionHasErrors('logo');
        }

        $this->assertSame('Établissement principal', $this->ecole->refresh()->nom);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_l_administrateur_ne_change_ni_le_prefixe_ni_l_etat_ni_une_autre_ecole(): void
    {
        $this->actingAs($this->admin)->put(route('admin.etablissement.update'), $this->identite([
            'id' => $this->autre->id, 'etablissement_id' => $this->autre->id,
            'prefixe_matricule' => 'PIRATE', 'actif' => 0,
            'logo' => UploadedFile::fake()->image('a.png'), 'cachet_chemin' => 'x',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('EP', $this->ecole->refresh()->prefixe_matricule);
        $this->assertTrue($this->ecole->actif);
        $this->assertSame('Autre École', $this->autre->refresh()->nom);
        $this->assertNull($this->autre->logo);
    }

    public function test_page_reservee_a_l_administrateur(): void
    {
        foreach (['enseignant', 'eleve', 'parent'] as $role) {
            $user = $this->compte($role, $this->ecole);
            $this->assertNotSame(200, $this->actingAs($user)->get(route('admin.etablissement.edit'))->status(), $role);
            $this->put(route('admin.etablissement.update'), $this->identite());
            $this->assertSame('Établissement principal', $this->ecole->refresh()->nom, $role);
        }
    }

    public function test_le_super_administrateur_modifie_la_meme_identite(): void
    {
        $super = User::factory()->create();
        $super->forceFill(['etablissement_id' => null])->save();
        $super->assignRole('super_admin');

        $this->actingAs($super)->put(route('plateforme.etablissements.update', $this->autre), $this->identite([
            'prefixe_matricule' => 'AUT', 'responsable_nom' => 'Mme Exemple', 'responsable_titre' => 'La Directrice', 'tutelle' => "Ministère\nInspection",
        ]))->assertSessionHasNoErrors();

        $this->autre->refresh();
        $this->assertSame('Travail et rigueur', $this->autre->devise);
        $this->assertSame('La Directrice', $this->autre->responsable_libelle);
    }

    public function test_chaque_document_porte_l_ecole_de_son_sujet(): void
    {
        $this->ecole->update(['nom' => 'Collège Les Palmiers']);

        foreach ([$this->ecole, $this->autre] as $ecole) {
            $admin = $ecole->is($this->ecole) ? $this->admin : $this->compte('administrateur', $ecole);
            $this->actingAs($admin);
            $annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
            $classe = Classe::create(['nom' => 'A', 'niveau' => 'CE1', 'capacite' => 30, 'annee_scolaire_id' => $annee->id]);
            $intrus = $ecole->is($this->ecole) ? 'Autre École' : 'Collège Les Palmiers';

            foreach (['admin.enseignants.imprimer', 'admin.parents.imprimer'] as $route) {
                $this->get(route($route))->assertOk()->assertSee($ecole->nom)->assertDontSee($intrus)->assertDontSee('Piaget');
            }

            $html = view('admin.classes.exports.eleves-pdf', [
                'classe' => $classe, 'eleves' => collect(), 'stats' => ['total' => 0, 'garcons' => 0, 'filles' => 0, 'taux_occupation' => 0],
            ])->render();
            $this->assertStringContainsString($ecole->nom, $html);
            $this->assertStringNotContainsString($intrus, $html);
            $this->assertStringStartsWith('%PDF', Pdf::loadHTML($html)->output());
        }
    }

    public function test_les_saisies_sont_echappees_dans_les_documents(): void
    {
        $this->ecole->update(['nom' => '<script>x()</script>', 'adresse' => '<img src=x>', 'tutelle' => '<b>t</b>', 'devise' => '<i>d</i>']);

        $html = view('documents.entete-officiel', ['ecole' => $this->ecole->fresh()])->render() . view('documents.entete', ['ecole' => $this->ecole->fresh()])->render();
        foreach (['<script>', '<img', '<b>t', '<i>d'] as $balise) {
            $this->assertStringNotContainsString($balise, $html);
        }
    }

    public function test_aucun_modele_ne_contient_d_ecole_en_dur(): void
    {
        foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views')) as $fichier) {
            $this->assertDoesNotMatchRegularExpression('/piaget|66327443/i', $fichier->getContents(), $fichier->getRelativePathname());
        }
    }

    public function test_supprimer_une_ecole_supprime_ses_images(): void
    {
        Storage::disk('local')->put("etablissements/{$this->autre->id}/signature-x.png", 'x');
        $this->autre->delete();
        Storage::disk('local')->assertMissing("etablissements/{$this->autre->id}/signature-x.png");
    }
}
