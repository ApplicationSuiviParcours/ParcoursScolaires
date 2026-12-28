<?php

namespace Tests\Feature;

use App\Models\{Document, DocumentDossier, Etablissement, User};
use App\Services\DocumentService;
use App\Support\EtablissementCourant;
use App\Support\JetonOnlyOffice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Documents de l'école modifiables avec OnlyOffice. */
class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'secret-de-test-onlyoffice';

    private Etablissement $ecole;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        Storage::fake('local');
        config(['onlyoffice.url' => 'https://docs.exemple.test', 'onlyoffice.url_interne' => 'http://onlyoffice.interne', 'onlyoffice.url_application' => 'http://gestparc.interne', 'onlyoffice.secret' => self::SECRET]);

        $this->ecole = Etablissement::query()->sole();
        $this->admin = $this->compte('administrateur');
        $this->actingAs($this->admin);
    }

    private function compte(string $role, ?Etablissement $ecole = null): User
    {
        return app(EtablissementCourant::class)->pour($ecole ?? $this->ecole, function () use ($role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role);

            return $user->fresh();
        });
    }

    private function docx(string $nom = 'courrier.docx'): UploadedFile
    {
        $zip = new \ZipArchive();
        $fichier = tempnam(sys_get_temp_dir(), 'doc');
        $zip->open($fichier, \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<w:document/>');
        $zip->close();

        return new UploadedFile($fichier, $nom, null, null, true);
    }

    /** Avis d'OnlyOffice, signé comme le fait le serveur (jeton dans le corps). */
    private function rappel(Document $document, array $avis, ?string $secret = null)
    {
        $adresse = parse_url($this->configuration($document)['editorConfig']['callbackUrl']);

        return $this->postJson($adresse['path'] . '?' . $adresse['query'], ['token' => JetonOnlyOffice::signer($avis, $secret ?? self::SECRET)]);
    }

    private function configuration(Document $document): array
    {
        return app(DocumentService::class)->configurationEditeur($document, $this->admin);
    }

    public function test_creer_un_document_word_ou_excel_vide(): void
    {
        $this->get(route('documents.index'))->assertOk()->assertSee('Nouveau document')->assertSee('Nouveau classeur');

        $this->post(route('documents.nouveau'), ['modele' => 'docx', 'titre' => 'Courrier aux parents'])
            ->assertRedirect(route('documents.editeur', Document::query()->sole()));
        $this->post(route('documents.nouveau'), ['modele' => 'xlsx']);

        [$word, $excel] = Document::query()->orderBy('id')->get();
        $this->assertSame('Courrier aux parents', $word->titre);
        $this->assertStringStartsWith('Classeur du ', $excel->titre);
        $this->assertStringStartsWith("documents/{$this->ecole->id}/", $word->chemin);

        // Les fichiers vides sont de vrais documents Office (archives ZIP lisibles)
        foreach ([$word, $excel] as $document) {
            $this->assertStringStartsWith("PK\x03\x04", Storage::disk('local')->get($document->chemin));
        }
        $this->assertNotNull(\PhpOffice\PhpSpreadsheet\IOFactory::load(Storage::disk('local')->path($excel->chemin)));

        $this->post(route('documents.nouveau'), ['modele' => 'exe'])->assertSessionHasErrors('modele');
    }

    public function test_envoyer_un_fichier_et_le_telecharger(): void
    {
        $this->post(route('documents.store'), ['fichier' => $this->docx('Règlement intérieur.docx')])->assertRedirect(route('documents.index'));
        $document = Document::query()->sole();
        $this->assertSame('Règlement intérieur', $document->titre);
        $this->assertSame('docx', $document->extension);

        $this->get(route('documents.index'))->assertSee('Règlement intérieur');
        $this->get(route('documents.telecharger', $document))->assertOk()->assertDownload();
        $this->assertStringContainsString(rawurlencode('Règlement intérieur.docx'), (string) $this->get(route('documents.telecharger', $document))->headers->get('content-disposition'));

        // Ni un autre type, ni un faux fichier Office
        $this->post(route('documents.store'), ['fichier' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('fichier');
        $faux = UploadedFile::fake()->createWithContent('faux.docx', 'pas un document');
        $this->post(route('documents.store'), ['fichier' => $faux])->assertSessionHasErrors('fichier');
        $this->assertSame(1, Document::query()->count());
    }

    public function test_seuls_l_administrateur_et_le_comptable_y_ont_acces(): void
    {
        $this->post(route('documents.nouveau'), ['modele' => 'docx']);
        $document = Document::query()->sole();

        $this->actingAs($this->compte('comptable'));
        $this->get(route('documents.index'))->assertOk()->assertSee($document->titre);
        $this->get(route('documents.editeur', $document))->assertOk();
        $this->delete(route('documents.destroy', $document))->assertForbidden();

        $this->actingAs($this->compte('enseignant'));
        $this->get(route('documents.index'))->assertForbidden();
        $this->get(route('documents.telecharger', $document))->assertForbidden();

        // Une autre école ne voit pas les documents de celle-ci
        $autre = Etablissement::create(['nom' => 'Autre école', 'prefixe_matricule' => 'AE']);
        $this->actingAs($this->compte('administrateur', $autre));
        $this->get(route('documents.index'))->assertOk()->assertDontSee($document->titre);
        $this->get(route('documents.telecharger', $document))->assertNotFound();
        $this->get(route('documents.editeur', $document))->assertNotFound();
    }

    public function test_configuration_de_l_editeur_signee(): void
    {
        $this->post(route('documents.nouveau'), ['modele' => 'xlsx', 'titre' => 'Budget']);
        $document = Document::query()->sole();

        $page = $this->get(route('documents.editeur', $document))->assertOk()
            ->assertSee('https://docs.exemple.test/web-apps/apps/api/documents/api.js', false);

        $configuration = $this->configuration($document);
        $this->assertSame('cell', $configuration['documentType']);
        $this->assertSame($document->cle, $configuration['document']['key']);
        $this->assertSame('edit', $configuration['editorConfig']['mode']);
        $this->assertStringStartsWith('http://gestparc.interne/onlyoffice/documents/', $configuration['document']['url']);
        $this->assertStringStartsWith('http://gestparc.interne/onlyoffice/documents/', $configuration['editorConfig']['callbackUrl']);

        // Le jeton reprend la configuration, signée avec le secret partagé
        $jeton = JetonOnlyOffice::lire($configuration['token'], self::SECRET);
        $this->assertSame($document->cle, $jeton['document']['key']);
        $this->assertNull(JetonOnlyOffice::lire($configuration['token'], 'autre-secret'));

        // OnlyOffice lit le fichier par l'adresse signée ; sans signature, refusé
        auth()->logout();
        $lecture = parse_url($configuration['document']['url']);
        $this->get($lecture['path'] . '?' . $lecture['query'])->assertOk();
        $this->get($lecture['path'])->assertForbidden();
    }

    public function test_sans_onlyoffice_la_bibliotheque_marche_quand_meme(): void
    {
        config(['onlyoffice.url' => '', 'onlyoffice.secret' => '']);
        $this->post(route('documents.nouveau'), ['modele' => 'docx'])->assertRedirect(route('documents.index'));
        $document = Document::query()->sole();

        $this->get(route('documents.index'))->assertOk()->assertSee('pas encore installé')->assertDontSee(route('documents.editeur', $document));
        $this->get(route('documents.editeur', $document))->assertRedirect(route('documents.index'));
    }

    public function test_enregistrement_par_onlyoffice_garde_l_ancienne_version(): void
    {
        $this->post(route('documents.nouveau'), ['modele' => 'docx', 'titre' => 'Rapport']);
        $document = Document::query()->sole();
        $ancienChemin = $document->chemin;
        $ancienneCle = $document->cle;

        Http::fake(['onlyoffice.interne/*' => Http::response('NOUVEAU CONTENU', 200)]);
        $comptable = $this->compte('comptable');

        // L'adresse publique donnée par OnlyOffice est lue par l'adresse interne
        $this->rappel($document, ['key' => $document->cle, 'status' => 2, 'url' => 'https://docs.exemple.test/cache/files/abc/output.docx', 'users' => [(string) $comptable->id]])
            ->assertOk()->assertExactJson(['error' => 0]);
        Http::assertSent(fn ($requete) => $requete->url() === 'http://onlyoffice.interne/cache/files/abc/output.docx');

        $document->refresh();
        $this->assertSame(2, $document->version);
        $this->assertSame('NOUVEAU CONTENU', Storage::disk('local')->get($document->chemin));
        $this->assertSame($comptable->id, $document->modifie_par);
        $this->assertNotSame($ancienneCle, $document->cle, 'nouvelle clé après enregistrement');
        $version = $document->versions()->sole();
        $this->assertSame(1, $version->version);
        $this->assertSame($ancienChemin, $version->chemin);
        $this->assertTrue(Storage::disk('local')->exists($ancienChemin));

        // L'ancienne version se télécharge depuis la fiche du document
        $this->get(route('documents.show', $document))->assertOk()->assertSee('Version 1');
        $this->get(route('documents.version', [$document, $version]))->assertOk()->assertDownload('Rapport (version 1).docx');

        // Avis « en cours de modification » ou « fermé sans changement » : rien ne change
        $this->rappel($document, ['key' => $document->cle, 'status' => 1])->assertExactJson(['error' => 0]);
        $this->rappel($document, ['key' => $document->cle, 'status' => 4])->assertExactJson(['error' => 0]);
        $this->assertSame(2, $document->refresh()->version);
    }

    public function test_avis_d_enregistrement_refuses(): void
    {
        $this->post(route('documents.nouveau'), ['modele' => 'docx']);
        $document = Document::query()->sole();
        Http::fake();

        // Mauvais secret, mauvaise clé, fichier hors du serveur OnlyOffice
        $this->rappel($document, ['key' => $document->cle, 'status' => 2, 'url' => 'http://onlyoffice.interne/f.docx'], 'faux-secret')->assertStatus(403);
        $this->rappel($document, ['key' => 'autre-cle', 'status' => 2, 'url' => 'http://onlyoffice.interne/f.docx'])->assertStatus(403);
        $this->rappel($document, ['key' => $document->cle, 'status' => 2, 'url' => 'http://169.254.169.254/latest/meta-data'])->assertStatus(403);
        $this->rappel($document, ['key' => $document->cle, 'status' => 2, 'url' => 'file:///etc/passwd'])->assertStatus(403);
        Http::assertNothingSent();

        // Adresse de rappel non signée par GEST'PARC
        $this->postJson("/onlyoffice/documents/{$document->id}/rappel", ['token' => JetonOnlyOffice::signer(['key' => $document->cle, 'status' => 2], self::SECRET)])->assertForbidden();

        $this->assertSame(1, $document->refresh()->version);
        $this->assertSame(0, $document->versions()->count());
    }

    public function test_renommer_et_supprimer(): void
    {
        $this->post(route('documents.nouveau'), ['modele' => 'docx', 'titre' => 'Brouillon']);
        $document = Document::query()->sole();
        app(DocumentService::class)->nouvelleVersion($document, 'v2', $this->admin->id);
        $chemins = [$document->refresh()->chemin, $document->versions()->value('chemin')];

        $this->patch(route('documents.renommer', $document), ['titre' => 'Courrier final'])->assertRedirect();
        $this->assertSame('Courrier final', $document->refresh()->titre);

        $this->delete(route('documents.destroy', $document))->assertRedirect(route('documents.index'));
        $this->assertSame(0, Document::query()->count());
        foreach ($chemins as $chemin) {
            Storage::disk('local')->assertMissing($chemin);
        }
        $this->assertDatabaseHas('journal_actions', ['action' => 'suppression', 'objet' => 'Document']);
    }

    public function test_courrier_a_en_tete_de_l_ecole(): void
    {
        $logo = \App\Support\ImageDocument::enregistrer(UploadedFile::fake()->image('logo.png', 300, 200), "etablissements/{$this->ecole->id}", 'logo');
        $signature = \App\Support\ImageDocument::enregistrer(UploadedFile::fake()->image('signature.png', 200, 80), "etablissements/{$this->ecole->id}", 'signature');
        $this->ecole->forceFill([
            'nom' => 'Lycée Les Palmiers', 'ville' => 'Libreville', 'adresse' => 'Quartier Louis', 'telephone' => '011 22 33 44',
            'email' => 'contact@palmiers.test', 'pays' => 'République Gabonaise', 'tutelle' => "Ministère de l'Éducation nationale",
            'responsable_titre' => 'Le Proviseur', 'responsable_nom' => 'M. Exemple', 'logo' => $logo, 'signature' => $signature,
        ])->save();

        $this->get(route('documents.index'))->assertSee('Nouveau courrier');
        $this->post(route('documents.nouveau'), ['modele' => 'courrier'])->assertRedirect();
        $document = Document::query()->sole();
        $this->assertSame('docx', $document->extension);
        $this->assertSame('Courrier du ' . now()->format('d/m/Y'), $document->titre);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open(Storage::disk('local')->path($document->chemin)));
        $entete = $zip->getFromName('word/header1.xml');
        $corps = $zip->getFromName('word/document.xml');

        $this->assertStringContainsString('LYCÉE LES PALMIERS', $entete);
        $this->assertStringContainsString('République Gabonaise', $entete);
        $this->assertStringContainsString('Ministère de l&apos;Éducation nationale', $entete);
        $this->assertStringContainsString('Tél : 011 22 33 44', $entete);
        $this->assertNotFalse($zip->getFromName('word/media/logo.png'), 'logo repris');
        $this->assertStringContainsString('contact@palmiers.test', $zip->getFromName('word/footer1.xml'));
        $this->assertStringContainsString('Libreville, le ' . now()->locale('fr')->isoFormat('D MMMM YYYY'), $corps);
        $this->assertStringContainsString('Le Proviseur', $corps);
        $this->assertStringContainsString('M. Exemple', $corps);

        // La signature n'est jamais mise dans un fichier modifiable
        $images = collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i))->filter(fn ($n) => str_starts_with($n, 'word/media/'));
        $this->assertSame(['word/media/logo.png'], $images->values()->all());

        // Chaque partie XML est bien formée
        foreach (['[Content_Types].xml', 'word/document.xml', 'word/header1.xml', 'word/footer1.xml', 'word/styles.xml', 'word/_rels/document.xml.rels', 'word/_rels/header1.xml.rels'] as $partie) {
            $this->assertNotFalse(simplexml_load_string($zip->getFromName($partie)), $partie);
        }
    }

    public function test_courrier_sans_logo(): void
    {
        $this->ecole->update(['ville' => null, 'sigle' => 'EPJP']);
        $this->post(route('documents.nouveau'), ['modele' => 'courrier']);
        $zip = new \ZipArchive();
        $zip->open(Storage::disk('local')->path(Document::query()->sole()->chemin));

        $this->assertFalse($zip->getFromName('word/media/logo.png'));
        $this->assertStringContainsString('EPJP', $zip->getFromName('word/header1.xml'));
        $this->assertStringContainsString('Le ' . now()->locale('fr')->isoFormat('D MMMM YYYY'), $zip->getFromName('word/document.xml'));
        $this->assertNotFalse(simplexml_load_string($zip->getFromName('word/header1.xml')));
    }

    public function test_document_prive_visible_seulement_par_son_auteur(): void
    {
        $comptable = $this->compte('comptable');
        $this->actingAs($comptable)->post(route('documents.nouveau'), ['modele' => 'docx', 'titre' => 'Brouillon du budget']);
        $document = Document::query()->sole();
        $this->assertFalse($document->prive);

        // Seul l'auteur peut le rendre privé
        $this->actingAs($this->admin)->patch(route('documents.confidentialite', $document), ['prive' => 1])->assertForbidden();
        $this->actingAs($comptable)->patch(route('documents.confidentialite', $document), ['prive' => 1])->assertRedirect();
        $this->assertTrue($document->fresh()->prive);
        $this->get(route('documents.index'))->assertSee('Brouillon du budget')->assertSee('Privé');

        // Pour les autres comptes, il n'existe pas
        $this->actingAs($this->admin);
        $this->get(route('documents.index'))->assertDontSee('Brouillon du budget');
        foreach (['documents.show', 'documents.editeur', 'documents.telecharger'] as $route) {
            $this->get(route($route, $document))->assertNotFound();
        }
        $this->patch(route('documents.renommer', $document), ['titre' => 'X'])->assertNotFound();
        $this->delete(route('documents.destroy', $document))->assertNotFound();

        // Partagé de nouveau : tout le monde le voit
        $this->actingAs($comptable)->patch(route('documents.confidentialite', $document), ['prive' => 0]);
        $this->actingAs($this->admin)->get(route('documents.index'))->assertSee('Brouillon du budget');
    }

    public function test_document_prive_dont_le_compte_n_existe_plus_reste_visible_par_l_administrateur(): void
    {
        $this->post(route('documents.nouveau'), ['modele' => 'docx', 'titre' => 'Ancien document']);
        Document::query()->sole()->forceFill(['prive' => true, 'cree_par' => null])->save();
        $document = Document::query()->sole();

        $this->get(route('documents.show', $document))->assertOk();
        $this->actingAs($this->compte('comptable'))->get(route('documents.show', $document))->assertNotFound();
    }

    public function test_dossiers_creer_renommer_ranger_et_supprimer(): void
    {
        $this->post(route('documents.dossiers.store'), ['nom' => '  Finances  '])->assertRedirect();
        $dossier = DocumentDossier::query()->sole();
        $this->assertSame('Finances', $dossier->nom);
        $this->assertSame($this->ecole->id, $dossier->etablissement_id);
        $this->post(route('documents.dossiers.store'), ['nom' => 'Finances'])->assertSessionHasErrors('nom', null, 'dossier');
        $this->post(route('documents.dossiers.store'), ['nom' => ''])->assertSessionHasErrors('nom', null, 'dossier');

        // Créé directement dans le dossier, ou rangé ensuite
        $this->post(route('documents.nouveau'), ['modele' => 'xlsx', 'titre' => 'Budget 2027', 'dossier_id' => $dossier->id]);
        $this->post(route('documents.nouveau'), ['modele' => 'docx', 'titre' => 'Note libre']);
        [$budget, $note] = Document::query()->orderBy('id')->get();
        $this->assertSame($dossier->id, $budget->dossier_id);
        $this->assertNull($note->dossier_id);

        $this->get(route('documents.index', ['dossier' => $dossier->id]))->assertOk()->assertSee('Budget 2027')->assertDontSee('Note libre');
        $this->get(route('documents.index', ['dossier' => 'aucun']))->assertOk()->assertSee('Note libre')->assertDontSee('Budget 2027');

        $this->patch(route('documents.deplacer', $note), ['dossier_id' => $dossier->id])->assertRedirect();
        $this->assertSame($dossier->id, $note->fresh()->dossier_id);
        $this->patch(route('documents.deplacer', $note), ['dossier_id' => null]);
        $this->assertNull($note->fresh()->dossier_id);

        $this->patch(route('documents.dossiers.update', $dossier), ['nom' => 'Comptabilité'])->assertRedirect();
        $this->assertSame('Comptabilité', $dossier->fresh()->nom);

        // Supprimer le dossier garde ses documents
        $this->delete(route('documents.dossiers.destroy', $dossier))->assertRedirect(route('documents.index'));
        $this->assertSame(0, DocumentDossier::query()->count());
        $this->assertNull($budget->fresh()->dossier_id);
        $this->assertSame(2, Document::query()->count());
    }

    public function test_les_dossiers_d_une_autre_ecole_sont_invisibles(): void
    {
        $autre = Etablissement::create(['nom' => 'Autre école', 'prefixe_matricule' => 'AE']);
        $etranger = app(EtablissementCourant::class)->pour($autre, fn () => DocumentDossier::create(['nom' => 'Secret']));
        $this->post(route('documents.nouveau'), ['modele' => 'docx']);
        $document = Document::query()->sole();

        $this->get(route('documents.index'))->assertDontSee('Secret');
        $this->patch(route('documents.deplacer', $document), ['dossier_id' => $etranger->id])->assertSessionHasErrors('dossier_id');
        $this->post(route('documents.nouveau'), ['modele' => 'docx', 'dossier_id' => $etranger->id])->assertSessionHasErrors('dossier_id');
        $this->patch(route('documents.dossiers.update', $etranger), ['nom' => 'Pris'])->assertNotFound();
        $this->delete(route('documents.dossiers.destroy', $etranger))->assertNotFound();
        $this->assertSame('Secret', $etranger->fresh()->nom);
        // Le même nom reste possible dans cette école
        $this->post(route('documents.dossiers.store'), ['nom' => 'Secret'])->assertSessionHasNoErrors();
    }
}
