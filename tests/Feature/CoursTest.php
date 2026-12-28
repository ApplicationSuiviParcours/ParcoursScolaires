<?php

namespace Tests\Feature;

use App\Models\AnneeScolaire;
use App\Models\Chapitre;
use App\Models\Classe;
use App\Models\Cours;
use App\Models\CoursConsultation;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\EnseignantMatiereClasse;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Notification;
use App\Models\ParentEleve;
use App\Models\User;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CoursTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";

    private Etablissement $ecole;
    private User $prof;
    private AnneeScolaire $annee;
    private Classe $a;
    private Classe $b;
    private Matiere $maths;
    private User $eleveA;
    private User $eleveB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('cours');

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        $this->monde($this->ecole);
    }

    /** Une année, deux classes, un enseignant de maths en classe A, un élève par classe. */
    private function monde(Etablissement $ecole, string $x = 'A'): void
    {
        app(EtablissementCourant::class)->pour($ecole, function () use ($x) {
            $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
            $this->a = Classe::create(['nom' => '6e A', 'niveau' => '6e', 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]);
            $this->b = Classe::create(['nom' => '6e B', 'niveau' => '6e', 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]);
            $this->maths = Matiere::create(['nom' => 'Maths', 'code' => "M$x", 'coefficient' => 2]);
            $this->prof = $this->enseignant("E$x");
            $this->affecter($this->prof, $this->a);
            $this->eleveA = $this->eleve("A$x", $this->a);
            $this->eleveB = $this->eleve("B$x", $this->b);
        });
    }

    private function compte(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        return $user->fresh();
    }

    private function identite(string $m): array
    {
        return ['nom' => "Nom$m", 'prenom' => 'P', 'genre' => 'm', 'date_naissance' => '2014-01-01', 'lieu_naissance' => 'X', 'adresse' => 'Y', 'telephone' => '1', 'statut' => true];
    }

    private function enseignant(string $m): User
    {
        $user = $this->compte('enseignant');
        Enseignant::create($this->identite($m) + ['matricule' => "ENS-$m", 'email' => $user->email, 'specialite' => 'x', 'user_id' => $user->id]);

        return $user->fresh();
    }

    private function affecter(User $prof, Classe $classe): void
    {
        EnseignantMatiereClasse::create(['enseignant_id' => $prof->enseignant->id, 'matiere_id' => $this->maths->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $classe->annee_scolaire_id]);
    }

    private function eleve(string $m, Classe $classe): User
    {
        $user = $this->compte('eleve');
        $eleve = Eleve::create($this->identite($m) + ['matricule' => "ELV-$m", 'date_inscription' => '2026-10-01', 'user_id' => $user->id]);
        Inscription::create(['eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $classe->annee_scolaire_id, 'date_inscription' => '2026-09-05', 'statut' => 'inscrit']);

        return $user->fresh();
    }

    private function parentDe(User $eleve): User
    {
        $user = $this->compte('parent');
        $parent = ParentEleve::create(['email' => $user->email, 'user_id' => $user->id] + $this->identite('P'));
        $eleve->eleve->parents()->attach($parent->id, ['lien_parental' => 'Parent']);

        return $user->fresh();
    }

    private function donnees(array $plus = []): array
    {
        return $plus + ['matiere_id' => $this->maths->id, 'classes' => [$this->a->id], 'titre' => 'Les fractions', 'action' => 'publier',
            'fichier' => UploadedFile::fake()->createWithContent('Leçon : fractions.pdf', self::PDF)];
    }

    private function deposer(array $plus = [], ?User $par = null)
    {
        return $this->actingAs($par ?? $this->prof)->post(route('enseignant.cours.store'), $this->donnees($plus));
    }

    /** L'élève et le parent ouvrent les cours dans l'application mobile. */
    private function fichierMobile(User $user, int $cours, bool $telecharger = false)
    {
        Sanctum::actingAs($user);
        $reponse = $this->get("/api/cours/$cours/fichier" . ($telecharger ? '?telecharger=1' : ''));
        $this->app['auth']->shouldUse('web');

        return $reponse;
    }

    private function dernier(): Cours
    {
        return Cours::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    public function test_publier_un_cours_et_le_lire_dans_la_bonne_classe_seulement(): void
    {
        $this->deposer(['chapitre' => 'Nombres', 'periode' => 'Trimestre 1', 'description' => 'À lire'])->assertSessionHasNoErrors();
        $cours = $this->dernier();

        $this->assertMatchesRegularExpression("#^{$this->ecole->id}/{$this->annee->id}/[0-9a-f-]{36}\.pdf$#", $cours->fichier_chemin);
        Storage::disk('cours')->assertExists($cours->fichier_chemin);

        // Notification à la seule classe concernée
        $this->assertSame([$this->eleveA->id], Notification::query()->where('title', 'Nouveau cours en Maths')->pluck('user_id')->all());

        Sanctum::actingAs($this->eleveA);
        $this->getJson('/api/eleve/cours')->assertOk()->assertSee('Les fractions')->assertSee('Nombres');
        $this->fichierMobile($this->eleveA, $cours->id)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment', $this->fichierMobile($this->eleveA, $cours->id, true)->headers->get('content-disposition'));
        $this->assertSame(2, CoursConsultation::count());

        Sanctum::actingAs($this->eleveB);
        $this->getJson('/api/eleve/cours')->assertOk()->assertDontSee('Les fractions');
        $this->fichierMobile($this->eleveB, $cours->id)->assertNotFound();

        Sanctum::actingAs($parent = $this->parentDe($this->eleveA));
        $this->getJson("/api/parent/eleve/{$this->eleveA->eleve->id}/cours")->assertOk()->assertSee('Les fractions');
        $this->fichierMobile($parent, $cours->id)->assertOk();
        $this->fichierMobile($this->parentDe($this->eleveB), $cours->id)->assertNotFound();
        $this->actingAs($this->compte('comptable'))->get(route('cours.fichier', $cours->id))->assertNotFound();

        $this->actingAs($this->prof)->get(route('enseignant.cours.show', $cours))->assertOk()->assertSee('1 élève(s) sur 1')->assertSee('2 lecture(s)');
        $this->get(route('enseignant.cours.index', ['q' => 'fract']))->assertOk()->assertSee('Les fractions');
        $this->get(route('enseignant.cours.index', ['q' => '%']))->assertDontSee('Les fractions');

        auth()->logout();
        $this->get(route('cours.fichier', $cours->id))->assertRedirect('/enseignant/login');
    }

    public function test_un_enseignant_ne_depose_que_pour_ses_classes_et_matieres(): void
    {
        $this->deposer(['classes' => [$this->b->id]])->assertSessionHasErrors('classes');
        $this->deposer(['classes' => [$this->a->id, $this->b->id]])->assertSessionHasErrors('classes');
        $autre = Matiere::create(['nom' => 'SVT', 'code' => 'SVT', 'coefficient' => 1]);
        $this->deposer(['matiere_id' => $autre->id])->assertSessionHasErrors('classes');
        $this->assertSame(0, Cours::count());
        $this->assertSame([], Storage::disk('cours')->allFiles());
    }

    public function test_fichiers_refuses(): void
    {
        // Vrai fichier sur le disque : le type est lu dans le contenu, pas dans le nom
        $chemin = tempnam(sys_get_temp_dir(), 'cours');
        file_put_contents($chemin, '<html><script>alert(1)</script></html>');
        $this->deposer(['fichier' => new UploadedFile($chemin, 'faux.pdf', 'application/pdf', null, true)])->assertSessionHasErrors('fichier');
        file_put_contents($chemin, self::PDF);
        clearstatcache();
        $this->deposer(['fichier' => new UploadedFile($chemin, 'vrai.pdf', 'application/pdf', null, true)])->assertSessionHasNoErrors();
        $this->dernier()->delete();
        Storage::fake('cours');
        $this->deposer(['fichier' => UploadedFile::fake()->createWithContent('cours.html', self::PDF)])->assertSessionHasErrors('fichier');
        config(['cours.taille_max_mo' => 1]);
        $this->deposer(['fichier' => UploadedFile::fake()->createWithContent('gros.pdf', self::PDF . str_repeat(' ', 1100000))])->assertSessionHasErrors('fichier');
        $this->deposer(['fichier' => null])->assertSessionHasErrors('fichier');
        $this->assertSame([], Storage::disk('cours')->allFiles());
    }

    public function test_brouillon_puis_programmation(): void
    {
        $this->travelTo('2026-12-20 10:00:00');
        $this->deposer(['action' => 'brouillon']);
        $cours = $this->dernier();
        $this->fichierMobile($this->eleveA, $cours->id)->assertNotFound();

        $this->actingAs($this->prof)->put(route('enseignant.cours.update', $cours), ['fichier' => null, 'action' => 'programmer'] + $this->donnees())->assertSessionHasErrors('publie_le');
        $this->put(route('enseignant.cours.update', $cours), ['fichier' => null, 'action' => 'programmer', 'publie_le' => '2026-12-21T08:00'] + $this->donnees())->assertSessionHasNoErrors();
        $this->assertSame('programme', $cours->fresh()->etat);
        $this->artisan('cours:notifier');
        $this->assertSame(0, Notification::count());
        $this->fichierMobile($this->eleveA, $cours->id)->assertNotFound();

        $this->travelTo('2026-12-21 08:01:00');
        $this->artisan('cours:notifier');
        $this->artisan('cours:notifier');
        $this->assertSame(1, Notification::count());
        $this->get(route('cours.fichier', $cours->id))->assertOk();
    }

    public function test_remplacer_supprimer_et_droits_entre_enseignants(): void
    {
        $this->deposer(['chapitre' => 'Nombres']);
        $cours = $this->dernier();
        $ancien = $cours->fichier_chemin;

        $collegue = $this->enseignant('E2');
        $this->affecter($collegue, $this->a);
        $this->actingAs($collegue)->get(route('enseignant.cours.show', $cours))->assertNotFound();
        $this->get(route('enseignant.cours.edit', $cours))->assertNotFound();
        $this->put(route('enseignant.cours.update', $cours), $this->donnees(['titre' => 'Piraté']))->assertNotFound();
        $this->delete(route('enseignant.cours.destroy', $cours))->assertNotFound();
        $this->get(route('cours.fichier', $cours->id))->assertNotFound();

        $this->actingAs($this->prof)->get(route('enseignant.cours.edit', $cours))->assertOk()->assertSee('Laisser publié');
        $this->put(route('enseignant.cours.update', $cours), $this->donnees(['titre' => 'Version 2', 'chapitre' => 'Nombres']))->assertSessionHasNoErrors();
        Storage::disk('cours')->assertMissing($ancien);
        Storage::disk('cours')->assertExists($cours->fresh()->fichier_chemin);
        $this->assertSame(1, Notification::count()); // pas de deuxième avis

        $this->put(route('enseignant.cours.chapitres'), ['chapitres' => [Chapitre::query()->sole()->id => ['titre' => 'Les nombres', 'ordre' => 3]]])->assertSessionHas('success');
        $this->assertSame('Les nombres', $cours->fresh()->chapitre->titre);

        $this->delete(route('enseignant.cours.destroy', $cours))->assertSessionHas('success');
        $this->assertSame([], Storage::disk('cours')->allFiles());
        $this->assertSame(0, Chapitre::count());
    }

    public function test_dupliquer_vers_l_annee_suivante_et_annees_passees_en_lecture_seule(): void
    {
        $this->deposer(['chapitre' => 'Nombres']);
        $cours = $this->dernier();
        $this->annee->update(['active' => false]);
        $nouvelle = AnneeScolaire::create(['nom' => '2027-2028', 'date_debut' => '2027-09-01', 'date_fin' => '2028-06-30', 'active' => true]);
        $classe = Classe::create(['nom' => '6e A', 'niveau' => '6e', 'capacite' => 30, 'annee_scolaire_id' => $nouvelle->id]);

        $this->put(route('enseignant.cours.update', $cours), $this->donnees())->assertForbidden();
        $this->delete(route('enseignant.cours.destroy', $cours))->assertForbidden();
        $this->get(route('enseignant.cours.show', $cours))->assertOk();
        $this->post(route('enseignant.cours.dupliquer', $cours), ['classes' => [$classe->id]])->assertSessionHasErrors('classes');

        $this->affecter($this->prof, $classe);
        $this->post(route('enseignant.cours.dupliquer', $cours), ['classes' => [$classe->id]])->assertSessionHasNoErrors();
        $copie = $this->dernier();
        $this->assertSame(['brouillon', $nouvelle->id, 'Nombres'], [$copie->etat, $copie->annee_scolaire_id, $copie->chapitre->titre]);
        $this->assertNotSame($cours->fichier_chemin, $copie->fichier_chemin);
        $this->assertCount(2, Storage::disk('cours')->allFiles());

        // L'élève n'a plus accès aux cours de l'année passée
        $this->fichierMobile($this->eleveA, $cours->id)->assertNotFound();
    }

    public function test_l_administration_masque_un_cours(): void
    {
        $admin = $this->compte('administrateur');
        $this->deposer();
        $cours = $this->dernier();

        $this->patch(route('admin.cours.masquer', $cours), ['motif' => 'Erreur de classe'])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.cours.index'))->assertOk()->assertSee('Les fractions');
        $this->patch(route('admin.cours.masquer', $cours))->assertSessionHasErrors('motif');
        $this->patch(route('admin.cours.masquer', $cours), ['motif' => 'Erreur de classe']);
        $this->fichierMobile($this->eleveA, $cours->id)->assertNotFound();
        $this->assertSame(1, Notification::query()->where('user_id', $this->prof->id)->count());

        // L'enseignant ne peut pas lever le masquage en republiant
        $this->actingAs($this->prof)->put(route('enseignant.cours.update', $cours), $this->donnees());
        $this->assertSame('masque', $cours->fresh()->etat);

        $this->actingAs($admin)->patch(route('admin.cours.masquer', $cours));
        $this->fichierMobile($this->eleveA, $cours->id)->assertOk();
        $this->actingAs($admin)->put(route('admin.cours.reglages'), ['cours_notifier_parents' => 1]);
        $parent = $this->parentDe($this->eleveA);
        $this->deposer(['titre' => 'Deux']);
        $this->assertSame(1, Notification::query()->where('user_id', $parent->id)->count());
    }

    public function test_deux_ecoles_separees(): void
    {
        $this->deposer();
        $cours = $this->dernier();
        $autre = Etablissement::create(['nom' => 'École B', 'prefixe_matricule' => 'EB']);
        $matiereA = $this->maths;
        $this->monde($autre, 'Z');
        $adminB = app(EtablissementCourant::class)->pour($autre, fn () => $this->compte('administrateur'));

        foreach ([$adminB, $this->prof] as $user) {
            $this->actingAs($user)->get(route('cours.fichier', $cours->id))->assertNotFound();
        }
        $this->fichierMobile($this->eleveA, $cours->id)->assertNotFound();
        $this->actingAs($adminB)->get(route('admin.cours.index'))->assertDontSee('Les fractions');
        $this->patch(route('admin.cours.masquer', $cours), ['motif' => 'Intrusion'])->assertNotFound();
        $this->deposer(['matiere_id' => $matiereA->id])->assertSessionHasErrors('matiere_id');
        $this->deposer()->assertSessionHasNoErrors();
        $this->assertStringStartsWith("$autre->id/", $this->dernier()->fichier_chemin);
    }

    public function test_api_mobile(): void
    {
        Sanctum::actingAs($this->prof);
        $this->getJson('/api/enseignant/cours')->assertOk()->assertJsonPath('affectations.0.classes.0.nom', '6e A');
        $this->postJson('/api/enseignant/cours', $this->donnees())->assertCreated()->assertJsonPath('cours.etat', 'publie');
        $this->postJson('/api/enseignant/cours', $this->donnees(['classes' => [$this->b->id]]))->assertUnprocessable();
        $cours = $this->dernier();

        $parent = $this->parentDe($this->eleveA);
        Sanctum::actingAs($this->eleveA);
        $this->getJson('/api/eleve/cours')->assertOk()->assertJsonPath('cours.0.titre', 'Les fractions')->assertJsonMissingPath('cours.0.fichier_chemin');
        $this->get("/api/cours/$cours->id/fichier")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->getJson('/api/etablissement')->assertOk()->assertJsonPath('nom', $this->ecole->nom)->assertJsonMissingPath('prefixe_matricule')
            ->assertJsonPath('couleurs.claire', \App\Support\Palette::hex($this->ecole->couleurPrincipale(), 600));
        $this->postJson('/api/enseignant/cours', $this->donnees())->assertForbidden();

        Sanctum::actingAs($parent);
        $this->getJson("/api/parent/eleve/{$this->eleveA->eleve->id}/cours")->assertOk()->assertJsonCount(1, 'cours');
        $this->assertSame(403, $this->getJson("/api/parent/eleve/{$this->eleveB->eleve->id}/cours")->status());
    }

    public function test_supprimer_une_matiere_utilisee_est_explique(): void
    {
        $this->deposer();
        $admin = $this->compte('administrateur');
        $this->actingAs($admin)->delete(route('admin.matieres.destroy', $this->maths))->assertRedirect()->assertSessionHas('error');
        $this->assertModelExists($this->maths);
        $this->actingAs($admin)->delete(route('admin.enseignants.destroy', $this->prof->enseignant))->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, Cours::count());
    }

    /** Tableau de bord mobile : matières et enseignants, examens, programme de la classe. */
    public function test_scolarite_mobile(): void
    {
        \App\Models\ClasseMatiere::create(['classe_id' => $this->a->id, 'matiere_id' => $this->maths->id, 'coefficient' => 3]);
        $this->deposer(['chapitre' => 'Nombres'])->assertRedirect();
        Chapitre::create(['enseignant_id' => $this->prof->enseignant->id, 'matiere_id' => $this->maths->id, 'annee_scolaire_id' => $this->annee->id, 'titre' => 'Géométrie', 'ordre' => 2]);
        $base = ['enseignant_id' => $this->prof->enseignant->id, 'classe_id' => $this->a->id, 'matiere_id' => $this->maths->id, 'annee_scolaire_id' => $this->annee->id, 'coefficient' => 1, 'bareme' => 20, 'periode' => 'Trimestre 1'];
        $passe = \App\Models\Evaluation::create($base + ['type' => 'examen', 'nom' => 'Examen 1', 'date_evaluation' => today()->subDays(3)]);
        \App\Models\Evaluation::create($base + ['type' => 'examen', 'nom' => 'Examen 2', 'date_evaluation' => today()->addDays(5)]);
        \App\Models\Evaluation::create($base + ['type' => 'devoir', 'nom' => 'Devoir', 'date_evaluation' => today()->addDays(2)]);
        \App\Models\Note::create(['eleve_id' => $this->eleveA->eleve->id, 'evaluation_id' => $passe->id, 'note' => 14.5]);

        Sanctum::actingAs($this->eleveA);
        $this->getJson('/api/eleve/matieres')->assertOk()
            ->assertJsonPath('matieres.0.nom', 'Maths')->assertJsonPath('matieres.0.coefficient', 3)
            ->assertJsonPath('matieres.0.enseignants.0.nom', 'P NomEA');
        $this->getJson('/api/eleve/examens')->assertOk()
            ->assertJsonCount(1, 'a_venir')->assertJsonPath('a_venir.0.nom', 'Examen 2')
            ->assertJsonCount(1, 'resultats')->assertJsonPath('resultats.0.note', 14.5);
        $this->getJson('/api/eleve/programme')->assertOk()
            ->assertJsonPath('matieres.0.chapitres.0.titre', 'Nombres')->assertJsonPath('matieres.0.chapitres.0.cours', 1)
            ->assertJsonPath('matieres.0.chapitres.1.titre', 'Géométrie');

        // L'élève de l'autre classe ne voit ni les examens ni le programme de la classe A
        Sanctum::actingAs($this->eleveB);
        $this->getJson('/api/eleve/examens')->assertJsonCount(0, 'a_venir')->assertJsonCount(0, 'resultats');
        $this->getJson('/api/eleve/programme')->assertJsonCount(0, 'matieres');

        Sanctum::actingAs($this->parentDe($this->eleveA));
        $id = $this->eleveA->eleve->id;
        $this->getJson("/api/parent/eleve/$id/examens")->assertOk()->assertJsonPath('resultats.0.nom', 'Examen 1');
        $this->getJson("/api/parent/eleve/$id/matieres")->assertOk()->assertJsonPath('classe', '6e A');
        $this->getJson("/api/parent/eleve/{$this->eleveB->eleve->id}/examens")->assertForbidden();
    }

    /** L'enseignant voit son propre emploi du temps, pas celui des autres. */
    public function test_emploi_du_temps_enseignant(): void
    {
        $autre = $this->enseignant('EZ');
        $base = ['classe_id' => $this->a->id, 'matiere_id' => $this->maths->id, 'annee_scolaire_id' => $this->annee->id, 'jour' => 1, 'salle' => 'S1'];
        \App\Models\EmploiDuTemps::create($base + ['enseignant_id' => $this->prof->enseignant->id, 'heure_debut' => '08:00', 'heure_fin' => '09:00']);
        \App\Models\EmploiDuTemps::create($base + ['enseignant_id' => $autre->enseignant->id, 'heure_debut' => '10:00', 'heure_fin' => '11:00']);

        Sanctum::actingAs($this->prof);
        $this->getJson('/api/enseignant/emploi-du-temps')->assertOk()
            ->assertJsonCount(1, 'emploi')->assertJsonPath('emploi.0.heure_debut', '08:00')->assertJsonPath('emploi.0.classe.nom', '6e A');

        Sanctum::actingAs($this->eleveA);
        $this->getJson('/api/enseignant/emploi-du-temps')->assertForbidden();
    }
}
