<?php

namespace Tests\Feature;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\ParentEleve;
use App\Models\Reinscription;
use App\Models\User;
use App\Services\CalculBulletinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReinscriptionsEtMoyennesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private AnneeScolaire $annee;
    private AnneeScolaire $suivante;
    private Classe $sixieme;
    private Classe $cinquieme;
    private Eleve $eleve;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->admin = $this->compte('administrateur');
        $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-10-01', 'date_fin' => '2027-06-30', 'active' => true]);
        $this->suivante = AnneeScolaire::create(['nom' => '2027-2028', 'date_debut' => '2027-10-01', 'date_fin' => '2028-06-30', 'active' => false]);
        $this->sixieme = Classe::create(['nom' => '6ème A', 'niveau' => '6ème', 'capacite' => 2, 'annee_scolaire_id' => $this->annee->id]);
        $this->cinquieme = Classe::create(['nom' => '5ème A', 'niveau' => '5ème', 'capacite' => 1, 'annee_scolaire_id' => $this->annee->id]);
        $this->eleve = $this->eleve('2026A0001');
        $this->inscrire($this->eleve, $this->sixieme, $this->annee);
    }

    private function compte(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => true, 'must_change_password' => false])->save();
        $user->assignRole($role);

        return $user;
    }

    private function eleve(string $matricule): Eleve
    {
        return Eleve::create([
            'user_id' => $this->compte('eleve')->id, 'matricule' => $matricule, 'nom' => 'Alpha', 'prenom' => 'Béa',
            'date_naissance' => '2012-01-01', 'lieu_naissance' => 'x', 'genre' => 'f', 'adresse' => 'x',
            'date_inscription' => '2026-10-01', 'statut' => true,
        ]);
    }

    private function inscrire(Eleve $eleve, Classe $classe, AnneeScolaire $annee): Inscription
    {
        return Inscription::create([
            'eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $annee->id,
            'date_inscription' => $annee->date_debut, 'statut' => true,
        ]);
    }

    private function reinscrire(Eleve $eleve, Classe $classe, AnneeScolaire $annee, string $statut = 'confirmee')
    {
        return $this->actingAs($this->admin)->post('/admin/reinscriptions', [
            'eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $annee->id,
            'date_reinscription' => '2027-09-01', 'statut' => $statut,
        ]);
    }

    private function noter(string $matiere, int $coefficient, float $note, float $bareme = 20, string $periode = 'Trimestre 1', ?AnneeScolaire $annee = null): Evaluation
    {
        $evaluation = Evaluation::create([
            'classe_id' => $this->sixieme->id, 'annee_scolaire_id' => ($annee ?? $this->annee)->id,
            'matiere_id' => Matiere::firstOrCreate(['code' => $matiere], ['nom' => $matiere, 'coefficient' => $coefficient])->id,
            'type' => 'devoir', 'nom' => "Devoir $matiere", 'date_evaluation' => '2026-11-01', 'bareme' => $bareme, 'coefficient' => 1, 'periode' => $periode,
        ]);
        Note::create(['eleve_id' => $this->eleve->id, 'evaluation_id' => $evaluation->id, 'note' => $note]);

        return $evaluation;
    }

    // ---------- Réinscriptions ----------

    public function test_reinscription_future_appliquee_a_l_activation_de_l_annee(): void
    {
        $this->reinscrire($this->eleve, $this->cinquieme, $this->suivante)->assertSessionHasNoErrors();

        // L'élève reste dans sa classe jusqu'à la rentrée
        $this->assertSame(1, Inscription::count());
        $this->assertEquals($this->sixieme->id, $this->eleve->fresh()->classe_id);

        $this->post("/admin/annee-scolaires/{$this->suivante->id}/activate")->assertSessionHas('success');

        $active = Inscription::actives()->sole();
        $this->assertEquals([$this->cinquieme->id, $this->suivante->id], [$active->classe_id, $active->annee_scolaire_id]);
        $this->assertEquals($this->cinquieme->id, $this->eleve->fresh()->classe_id);
        $this->assertSame(2, Inscription::count()); // l'ancienne reste en historique
    }

    public function test_reinscription_en_attente_puis_confirmee_dans_l_annee_active(): void
    {
        $nouveau = $this->eleve('2026A0002');
        $this->reinscrire($nouveau, $this->cinquieme, $this->annee, 'en_attente');
        $this->assertSame(0, $nouveau->inscriptions()->count());

        $donnees = ['classe_id' => $this->cinquieme->id, 'date_reinscription' => '2026-10-01', 'statut' => 'confirmee'];
        $url = '/admin/reinscriptions/' . Reinscription::sole()->id;

        $this->put($url, $donnees)->assertSessionHasNoErrors();
        $this->assertEquals($this->cinquieme->id, $nouveau->inscriptions()->actives()->sole()->classe_id);

        $this->put($url, $donnees)->assertSessionHasNoErrors(); // sans doublon
        $this->put($url, ['classe_id' => $this->sixieme->id] + $donnees)->assertSessionHasNoErrors(); // change de classe
        $this->assertEquals($this->sixieme->id, $nouveau->inscriptions()->actives()->sole()->classe_id);

        $this->put($url, ['classe_id' => $this->sixieme->id, 'statut' => 'annulee'] + $donnees)->assertSessionHas('warning');
        $this->assertSame(1, $nouveau->inscriptions()->actives()->count());
    }

    public function test_reinscription_refusee_si_deja_inscrit_ailleurs_ou_classe_pleine(): void
    {
        $this->reinscrire($this->eleve, $this->cinquieme, $this->annee)->assertSessionHasErrors('classe_id');

        $this->inscrire($this->eleve('2026A0002'), $this->cinquieme, $this->annee);
        $this->reinscrire($this->eleve('2026A0003'), $this->cinquieme, $this->annee)->assertSessionHasErrors('classe_id');

        $this->assertSame(0, Reinscription::count());
    }

    public function test_l_activation_continue_malgre_un_refus(): void
    {
        $autre = $this->eleve('2026A0002');
        $this->reinscrire($this->eleve, $this->cinquieme, $this->suivante);
        $this->reinscrire($autre, $this->cinquieme, $this->suivante); // une seule place

        $this->post("/admin/annee-scolaires/{$this->suivante->id}/activate")
            ->assertSessionHas('success', fn ($message) => str_contains($message, '1 élève(s) réinscrit(s)') && str_contains($message, 'capacité'));

        $this->assertTrue($this->suivante->fresh()->active);
        $this->assertSame(1, Inscription::actives()->where('annee_scolaire_id', $this->suivante->id)->count());
    }

    // ---------- Moyennes ----------

    public function test_meme_moyenne_partout(): void
    {
        $this->noter('Maths', 4, 36, 40);   // 18/20
        $this->noter('Sport', 1, 8);        // T1 = (18*4 + 8) / 5 = 16
        $this->noter('Maths', 4, 12, 20, 'Trimestre 2'); // T2 = 12, année = 14
        $ancienne = AnneeScolaire::create(['nom' => '2025-2026', 'date_debut' => '2025-10-01', 'date_fin' => '2026-06-30', 'active' => false]);
        $this->noter('Maths', 4, 2, 20, 'Trimestre 1', $ancienne); // n'entre pas dans l'année en cours

        $calcul = app(CalculBulletinService::class);
        $this->assertSame(14.0, $calcul->moyenneActuelle($this->eleve->id));
        $this->assertSame(14.0, $calcul->moyenneClasse($this->sixieme->id));

        $compteEleve = $this->eleve->user;
        $this->actingAs($compteEleve, 'sanctum')->getJson('/api/eleve/dashboard')->assertOk()
            ->assertJsonPath('stats.moyenne_generale', 14)->assertJsonPath('stats.moyenne_classe', 14);
        $this->getJson('/api/eleve/notes?annee_scolaire_id=' . $this->annee->id)->assertOk()
            ->assertJsonPath('stats.moyenne_generale', 14)->assertJsonFragment(['note' => 36, 'note_sur_20' => 18, 'bareme' => 40]);
        $this->getJson('/api/eleve/notes?periode=Trimestre+1&annee_scolaire_id=' . $this->annee->id)->assertOk()->assertJsonPath('stats.moyenne_generale', 16);

        $parent = $this->compte('parent');
        $fiche = ParentEleve::create(['user_id' => $parent->id, 'nom' => 'Zed', 'prenom' => 'Zoé', 'genre' => 'f', 'telephone' => '1', 'adresse' => 'x', 'email' => $parent->email, 'statut' => true]);
        $this->eleve->parents()->attach($fiche->id, ['lien_parental' => 'Mère']);
        $this->actingAs($parent, 'sanctum')->getJson('/api/parent/dashboard')->assertOk()->assertJsonPath('data.0.stats.moyenne_generale', 14);

        // Le dernier bulletin est le plus récent par sa date, même enregistré avant un plus ancien
        $ids = ['eleve_id' => $this->eleve->id, 'classe_id' => $this->sixieme->id, 'annee_scolaire_id' => $this->annee->id, 'moyenne_generale' => 12, 'status' => 'publie'];
        \App\Models\Bulletin::create($ids + ['periode' => 'Trimestre 2', 'date_bulletin' => '2027-03-20']);
        \App\Models\Bulletin::create($ids + ['periode' => 'Trimestre 1', 'date_bulletin' => '2026-12-18']);
        $this->getJson('/api/parent/dashboard')->assertOk()->assertJsonPath('data.0.stats.dernier_bulletin.periode', 'Trimestre 2');
        $this->actingAs($compteEleve, 'sanctum')->getJson('/api/eleve/dashboard')->assertOk()->assertJsonPath('bulletin_recent.periode', 'Trimestre 2');

        $this->actingAs($this->admin, 'web');
        $this->assertSame(14.0, $this->get("/admin/eleves/{$this->eleve->id}")->assertOk()->viewData('stats')['moyenne_generale']);
        $this->assertSame(16.0, $this->get('/admin/notes/by-classe?' . http_build_query(['classe_id' => $this->sixieme->id, 'annee_scolaire_id' => $this->annee->id, 'periode' => 'Trimestre 1']))
            ->assertOk()->viewData('moyennes')[$this->eleve->id]);
    }

    public function test_statistiques_et_seuils_suivent_le_bareme(): void
    {
        $evaluation = $this->noter('Maths', 1, 15, 40); // 7,5/20 : un échec
        $this->noter('Sport', 1, 8, 10);                // 16/20 : une réussite

        $this->assertSame(0.0, (float) $evaluation->fresh()->tauxReussite());
        $this->assertSame(['total' => 2, 'moyenne_generale' => 11.75, 'note_max' => 16.0, 'note_min' => 7.5, 'reussites' => 1, 'echecs' => 1], Note::statistiquesSur20());
        $this->assertSame('Faible', $evaluation->notes()->first()->appreciation_auto);

        $notes = $this->actingAs($this->admin)->get('/admin/notes?note_min=10')->assertOk()->viewData('notes');
        $this->assertSame([8.0], $notes->pluck('note')->all());
        // Le formulaire connaît le barème de chaque évaluation, et la note dépassant le barème est refusée
        $this->get('/admin/notes/create')->assertOk()->assertSee('bareme\\u0022:40', false);
        $eleve = $evaluation->notes()->first()->eleve_id;
        $evaluation->notes()->delete();
        $this->post('/admin/notes', ['eleve_id' => $eleve, 'evaluation_id' => $evaluation->id, 'note' => 41])->assertSessionHasErrors('note');
        $this->post('/admin/notes', ['eleve_id' => $eleve, 'evaluation_id' => $evaluation->id, 'note' => 32])->assertRedirect(route('admin.evaluations.show', $evaluation));
        $this->get('/admin/notes/by-classe?classe_id=' . $evaluation->classe_id . '&periode=' . urlencode($evaluation->periode))->assertOk()->assertSee('32');
        $this->get(route('admin.notes.by-eleve', $eleve))->assertOk()->assertSee('/ 40');
        $this->get(route('admin.notes.import'))->assertOk();
    }
}
