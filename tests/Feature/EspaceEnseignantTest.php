<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\EnseignantMatiereClasse;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Notification;
use App\Models\ParentEleve;
use App\Models\User;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EspaceEnseignantTest extends TestCase
{
    use RefreshDatabase;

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

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        $this->monde($this->ecole);
    }

    public function test_administration_des_enseignants_et_de_leurs_affectations(): void
    {
        $admin = $this->compte('administrateur');
        $prof = Enseignant::query()->where('user_id', $this->prof->id)->sole();
        $this->actingAs($admin);

        $this->get(route('admin.enseignants.index'))->assertOk()->assertSee($prof->nom);
        $this->get(route('admin.enseignants.create'))->assertOk();
        $this->get(route('admin.enseignants.edit', $prof))->assertOk();
        $this->get(route('admin.enseignants.show', $prof))->assertOk()->assertSee('6e A')->assertSee('Réinitialiser le mot de passe');

        $this->get(route('admin.enseignant_matiere_classes.create', ['enseignant_id' => $prof->id]))->assertOk();
        $donnees = ['enseignant_id' => $prof->id, 'matiere_id' => $this->maths->id, 'classe_id' => $this->b->id, 'annee_scolaire_id' => $this->annee->id];
        $this->post(route('admin.enseignant_matiere_classes.store'), $donnees)->assertRedirect(route('admin.enseignants.show', $prof));
        $this->assertTrue($prof->enseigneA(Eleve::query()->where("user_id", $this->eleveB->id)->value("id"), $this->maths->id));

        // Pas de doublon
        $this->post(route('admin.enseignant_matiere_classes.store'), $donnees)->assertSessionHas('error');
        $affectation = EnseignantMatiereClasse::query()->where($donnees)->sole();
        $this->get(route('admin.enseignant_matiere_classes.index', ['classe_id' => $this->b->id]))->assertOk()->assertSee('Filtres actifs');
        $this->get(route('admin.enseignant_matiere_classes.show', $affectation))->assertRedirect(route('admin.enseignants.show', $prof));
        $this->get(route('admin.enseignant_matiere_classes.edit', $affectation))->assertOk();
    }

    public function test_emploi_du_temps_de_l_administration(): void
    {
        $this->actingAs($this->compte('administrateur'));
        $prof = Enseignant::query()->where('user_id', $this->prof->id)->sole();
        $cours = ['classe_id' => $this->a->id, 'matiere_id' => $this->maths->id, 'enseignant_id' => $prof->id, 'annee_scolaire_id' => $this->annee->id,
            'jour' => 2, 'heure_debut' => '08:00', 'heure_fin' => '09:30', 'salle' => 'B12'];

        $this->get(route('admin.emploi_du_temps.create', ['classe_id' => $this->a->id]))->assertOk();
        $this->post(route('admin.emploi_du_temps.store'), $cours)
            ->assertRedirect(route('admin.emploi_du_temps.index', ['classe_id' => $this->a->id, 'annee_scolaire_id' => $this->annee->id]));

        // Même enseignant, même heure, autre classe : refusé
        $this->post(route('admin.emploi_du_temps.store'), ['classe_id' => $this->b->id, 'heure_debut' => '09:00', 'heure_fin' => '10:00', 'salle' => 'C1'] + $cours)
            ->assertSessionHasErrors('conflict');

        $this->get(route('admin.emploi_du_temps.index', ['classe_id' => $this->a->id]))->assertOk()->assertSee('Semaine de 6e A')->assertSeeInOrder(['Mardi', '08:00', 'Maths']);
        $this->get(route('admin.emploi_du_temps.byEnseignant', ['enseignant_id' => $prof->id]))->assertRedirect(route('admin.emploi_du_temps.index', ['enseignant_id' => $prof->id]));
        $emploi = \App\Models\EmploiDuTemps::query()->sole();
        $this->get(route('admin.emploi_du_temps.edit', $emploi))->assertOk()->assertSee('value="08:00"', false);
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

    private function affectation(): EnseignantMatiereClasse
    {
        return EnseignantMatiereClasse::query()->where('enseignant_id', $this->prof->enseignant->id)->firstOrFail();
    }

    private function evaluation(array $plus = []): Evaluation
    {
        return Evaluation::create($plus + ['enseignant_id' => $this->prof->enseignant->id, 'classe_id' => $this->a->id, 'matiere_id' => $this->maths->id, 'annee_scolaire_id' => $this->annee->id,
            'type' => 'devoir', 'nom' => 'Devoir 1', 'date_evaluation' => today(), 'coefficient' => 1, 'bareme' => 10, 'periode' => $this->ecole->periodes()[0]]);
    }

    private function appel(array $eleves, array $plus = []): array
    {
        return $plus + ['matiere_id' => $this->maths->id, 'date_absence' => today()->toDateString(), 'heure_debut' => '08:00', 'heure_fin' => '09:00',
            'absences' => array_map(fn (User $u) => ['eleve_id' => $u->eleve->id, 'motif' => 'Retard du bus'], $eleves)];
    }

    public function test_le_tableau_de_bord_ne_montre_que_les_classes_de_lenseignant(): void
    {
        Sanctum::actingAs($this->prof);
        $this->getJson('/api/enseignant/dashboard')->assertOk()
            ->assertJsonCount(1, 'assignments')->assertJsonPath('assignments.0.classe_id', $this->a->id)->assertJsonPath('assignments.0.nb_eleves', 1)
            ->assertJsonPath('stats.total_eleves', 1)->assertJsonPath('periodes', $this->ecole->periodes());
        $this->getJson("/api/enseignant/classes/{$this->a->id}/eleves")->assertOk()->assertJsonCount(1, 'eleves');
        $this->getJson("/api/enseignant/classes/{$this->b->id}/eleves")->assertForbidden();

        Sanctum::actingAs($this->eleveA);
        $this->getJson('/api/enseignant/dashboard')->assertForbidden();
    }

    public function test_creer_modifier_et_supprimer_une_evaluation(): void
    {
        Sanctum::actingAs($this->prof);
        $donnees = ['matiere_classe_id' => $this->affectation()->id, 'nom' => 'Contrôle', 'type' => 'interrogation', 'periode' => $this->ecole->periodes()[0], 'date_evaluation' => today()->toDateString(), 'coefficient' => 2, 'bareme' => 40];

        $id = $this->postJson('/api/enseignant/evaluations', $donnees)->assertCreated()->assertJsonPath('evaluation.bareme', 40)->json('evaluation.id');
        $this->postJson('/api/enseignant/evaluations', ['periode' => 'Jamais'] + $donnees)->assertJsonValidationErrorFor('periode');
        $this->postJson('/api/enseignant/notes/bulk', ['evaluation_id' => $id, 'notes' => [['eleve_id' => $this->eleveA->eleve->id, 'note' => 35]]])->assertOk();
        $this->getJson('/api/enseignant/evaluations')->assertOk()->assertJsonPath('data.0.notes_count', 1);
        $this->putJson("/api/enseignant/evaluations/$id", ['bareme' => 20])->assertJsonValidationErrorFor('bareme');
        $this->putJson("/api/enseignant/evaluations/$id", ['nom' => 'Contrôle 1', 'enseignant_id' => 999])->assertOk();
        $this->assertSame($this->prof->enseignant->id, Evaluation::find($id)->enseignant_id);
        $this->deleteJson("/api/enseignant/evaluations/$id")->assertStatus(409);

        $vide = $this->evaluation();
        $this->deleteJson("/api/enseignant/evaluations/$vide->id")->assertOk();

        $collegue = $this->enseignant('C');
        $this->affecter($collegue, $this->a);
        Sanctum::actingAs($collegue);
        $this->getJson("/api/enseignant/evaluations/$id")->assertForbidden();
        $this->postJson('/api/enseignant/evaluations', $donnees)->assertForbidden();
    }

    public function test_saisir_et_effacer_les_notes_de_la_classe_seulement(): void
    {
        Sanctum::actingAs($this->prof);
        $evaluation = $this->evaluation();
        $saisir = fn (User $u, $note) => $this->postJson('/api/enseignant/notes/bulk', ['evaluation_id' => $evaluation->id, 'notes' => [['eleve_id' => $u->eleve->id, 'note' => $note]]]);

        $saisir($this->eleveA, 8.5)->assertOk();
        $this->getJson("/api/enseignant/evaluations/$evaluation->id")->assertOk()->assertJsonCount(1, 'eleves')->assertJsonPath('eleves.0.note', 8.5);
        $saisir($this->eleveA, 12)->assertStatus(422);
        $saisir($this->eleveB, 5)->assertStatus(422);
        $this->assertSame(1, Note::query()->count());

        $this->actingAs($this->prof)->post(route('enseignant.notes.quick.store', $evaluation->id), ['notes' => [$this->eleveB->eleve->id => 5]])->assertSessionHas('error');
        $this->assertSame(1, Note::query()->count());

        Sanctum::actingAs($this->prof);
        $saisir($this->eleveA, null)->assertOk()->assertJsonPath('notes_count', 0);
    }

    public function test_faire_lappel_previent_les_parents_une_seule_fois(): void
    {
        $parent = $this->parentDe($this->eleveA);
        Sanctum::actingAs($this->prof);

        $this->postJson('/api/enseignant/absences/bulk', $this->appel([$this->eleveA]))->assertCreated()->assertJsonPath('enregistrees', 1);
        $this->postJson('/api/enseignant/absences/bulk', $this->appel([$this->eleveA], ['heure_debut' => '08:30', 'heure_fin' => '09:30']))->assertCreated()->assertJsonPath('deja_signalees', 1);
        $this->postJson('/api/enseignant/absences/bulk', $this->appel([$this->eleveB]))->assertStatus(422);

        $absence = Absence::query()->sole();
        $this->assertSame('Retard du bus', $absence->motif);
        $this->assertSame($this->annee->id, $absence->annee_scolaire_id);
        $this->assertSame(1, Notification::query()->where('user_id', $parent->id)->count());

        $this->postJson('/api/enseignant/absences/bulk', $this->appel([$this->eleveA], ['heure_debut' => '09:00', 'heure_fin' => '10:00']))->assertJsonPath('enregistrees', 1);
        $this->getJson('/api/enseignant/absences')->assertOk()->assertJsonCount(2, 'data');
        $this->deleteJson("/api/enseignant/absences/$absence->id")->assertOk();

        // Le jour affiché aux familles ne doit pas dépendre du fuseau horaire du téléphone.
        Sanctum::actingAs($this->eleveA);
        $this->assertStringContainsString('"date_absence":"' . today()->toDateString() . '"', $this->getJson('/api/eleve/absences')->assertOk()->getContent());
    }

    public function test_un_collegue_ne_voit_ni_ne_touche_les_absences_des_autres_classes(): void
    {
        $collegue = $this->enseignant('C');
        $this->affecter($collegue, $this->b);
        $absence = Absence::create(['eleve_id' => $this->eleveA->eleve->id, 'matiere_id' => $this->maths->id, 'date_absence' => today(), 'heure_debut' => '08:00', 'heure_fin' => '09:00', 'annee_scolaire_id' => $this->annee->id, 'justifiee' => false]);

        Sanctum::actingAs($collegue);
        $this->getJson('/api/enseignant/absences')->assertOk()->assertJsonCount(0, 'data');
        $this->deleteJson("/api/enseignant/absences/$absence->id")->assertForbidden();

        $this->actingAs($collegue)->put(route('enseignant.absences.justify', $absence->id), ['motif' => 'x'])->assertForbidden();
        $this->get(route('enseignant.absences.eleves', $this->a->id))->assertForbidden();
        $this->assertFalse($absence->fresh()->justifiee);
    }

    public function test_une_absence_saisie_sur_le_site_porte_lannee_en_cours(): void
    {
        $this->annee->update(['active' => false]);
        $nouvelle = AnneeScolaire::create(['nom' => '2027-2028', 'date_debut' => '2027-09-01', 'date_fin' => '2028-06-30', 'active' => true]);

        $this->actingAs($this->prof)->post(route('enseignant.absences.store'), ['eleve_id' => $this->eleveA->eleve->id, 'matiere_id' => $this->maths->id, 'date_absence' => today()->toDateString(), 'heure_debut' => '08:00', 'heure_fin' => '09:00'])
            ->assertSessionHasNoErrors();
        $this->assertSame($nouvelle->id, Absence::query()->sole()->annee_scolaire_id);
    }

    public function test_les_pages_de_lespace_enseignant_saffichent(): void
    {
        $evaluation = Evaluation::create(['nom' => 'Devoir 1', 'type' => 'devoir', 'classe_id' => $this->a->id, 'matiere_id' => $this->maths->id, 'enseignant_id' => $this->prof->enseignant->id, 'annee_scolaire_id' => $this->annee->id, 'date_evaluation' => today(), 'coefficient' => 1, 'bareme' => 20, 'periode' => 'Trimestre 1']);
        $note = Note::create(['eleve_id' => $this->eleveA->eleve->id, 'evaluation_id' => $evaluation->id, 'note' => 12]);
        $absence = Absence::create(['eleve_id' => $this->eleveA->eleve->id, 'matiere_id' => $this->maths->id, 'date_absence' => today(), 'heure_debut' => '08:00', 'heure_fin' => '09:00', 'annee_scolaire_id' => $this->annee->id, 'justifiee' => false]);

        $this->actingAs($this->prof);
        foreach (['enseignant.classes', 'enseignant.notes.index', 'enseignant.absences.index', 'enseignant.absences.create', 'enseignant.absences.statistiques', 'enseignant.absences.calendrier', 'enseignant.emploi-du-temps', 'enseignant.statistiques', 'enseignant.profil'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('enseignant.notes.quick', $evaluation))->assertOk()->assertSee('NomAA');
        $this->get(route('enseignant.notes.edit', $note->id))->assertOk()->assertSee('Devoir 1');
        $this->get(route('enseignant.absences.edit', $absence->id))->assertOk()->assertSee('Modifier l');

        // Les anciennes pages renvoient vers la page qui les remplace
        $this->get(route('enseignant.notes.create', ['evaluation' => $evaluation->id]))->assertRedirect(route('enseignant.notes.quick', $evaluation));
        $this->get(route('enseignant.notes.show', $note->id))->assertRedirect(route('enseignant.notes.edit', $note->id));
        $this->get(route('enseignant.absences.show', $absence->id))->assertRedirect(route('enseignant.absences.edit', $absence->id));
        $this->get(route('enseignant.absences.calendrier', ['mois' => 13]))->assertSessionHasErrors('mois');
    }

    public function test_une_absence_dune_autre_matiere_se_justifie_mais_ne_se_supprime_pas(): void
    {
        $francais = Matiere::create(['nom' => 'Français', 'code' => 'FR', 'coefficient' => 2]);
        $absence = Absence::create(['eleve_id' => $this->eleveA->eleve->id, 'matiere_id' => $francais->id, 'date_absence' => today(), 'heure_debut' => '08:00', 'heure_fin' => '09:00', 'annee_scolaire_id' => $this->annee->id, 'justifiee' => false]);

        $this->actingAs($this->prof);
        $this->get(route('enseignant.absences.edit', $absence->id))->assertOk()->assertSee('seul le professeur concerné', false)->assertDontSee('Supprimer l');
        $this->delete(route('enseignant.absences.destroy', $absence->id))->assertForbidden();
        $this->put(route('enseignant.absences.justify', $absence->id), ['motif' => 'Maladie'])->assertRedirect();
        $this->assertTrue($absence->fresh()->justifiee);
        $this->assertNotNull($absence->fresh());
    }
}
