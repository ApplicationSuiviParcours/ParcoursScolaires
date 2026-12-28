<?php

namespace Tests\Feature;

use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\User;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReglagesTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $ecole;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['administrateur', 'enseignant', 'eleve', 'parent'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
        $this->ecole = Etablissement::query()->sole();
        $this->admin = $this->administrateur($this->ecole);
    }

    private function administrateur(Etablissement $ecole): User
    {
        return app(EtablissementCourant::class)->pour($ecole, function () {
            $user = User::factory()->create();
            $user->assignRole('administrateur');

            return $user->fresh();
        });
    }

    private function reglages(array $plus = []): array
    {
        return $plus + ['systeme_periodes' => 'semestre', 'note_max' => 10, 'seuil_passage' => 6, 'monnaie' => 'XAF', 'prefixe_matricule' => 'csm'];
    }

    /** @return array{classe: Classe, annee: AnneeScolaire, matiere: Matiere, eleve: Eleve} */
    private function scolarite(Etablissement $ecole, string $code = 'M1'): array
    {
        return app(EtablissementCourant::class)->pour($ecole, function () use ($code) {
            $annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
            $classe = Classe::create(['nom' => 'A', 'niveau' => 'CE1', 'capacite' => 30, 'annee_scolaire_id' => $annee->id]);
            $matiere = Matiere::create(['nom' => 'Maths', 'code' => $code, 'coefficient' => 2]);
            $eleve = Eleve::create(['nom' => 'Test', 'prenom' => 'Un', 'genre' => 'm', 'date_naissance' => '2015-01-01', 'lieu_naissance' => 'X', 'adresse' => 'Y', 'matricule' => "T-$code", 'date_inscription' => '2026-10-01', 'statut' => true]);

            return compact('annee', 'classe', 'matiere', 'eleve');
        });
    }

    private function bulletin(array $s, string $periode, float $moyenne): Bulletin
    {
        return Bulletin::create(['eleve_id' => $s['eleve']->id, 'classe_id' => $s['classe']->id, 'annee_scolaire_id' => $s['annee']->id, 'periode' => $periode,
            'moyenne_generale' => $moyenne, 'date_bulletin' => '2027-01-10', 'status' => 'publie']);
    }

    public function test_les_valeurs_par_defaut_sont_celles_d_avant(): void
    {
        $this->assertSame(['Trimestre 1', 'Trimestre 2', 'Trimestre 3'], $this->ecole->periodes());
        $this->assertSame('15,50/20', $this->ecole->noteAvecMax(15.5));
        $this->assertSame(10.0, $this->ecole->seuil_sur20);
    }

    public function test_l_administrateur_enregistre_ses_reglages(): void
    {
        $this->actingAs($this->admin)->put(route('admin.etablissement.reglages'), $this->reglages())->assertSessionHasNoErrors();

        $ecole = $this->ecole->fresh();
        $this->assertSame(['Semestre 1', 'Semestre 2'], $ecole->periodes());
        $this->assertSame('7,75/10', $ecole->noteAvecMax(15.5));
        $this->assertSame(12.0, $ecole->seuil_sur20);
        $this->assertSame('CSM', $ecole->prefixe_matricule);
        $this->get(route('admin.evaluations.create'))->assertOk()->assertSee('Semestre 2')->assertDontSee('Trimestre')->assertSee('value="10"', false);
    }

    public function test_reglages_refuses(): void
    {
        Etablissement::create(['nom' => 'Autre', 'prefixe_matricule' => 'PRIS']);
        $this->actingAs($this->admin);

        foreach ([['note_max' => 15], ['seuil_passage' => 10], ['seuil_passage' => 0], ['systeme_periodes' => 'mois'], ['prefixe_matricule' => 'PRIS'], ['prefixe_matricule' => 'é!']] as $cas) {
            $this->put(route('admin.etablissement.reglages'), $cas + $this->reglages())->assertSessionHasErrorsIn('reglages', [array_key_first($cas)]);
        }
        $this->assertSame(20, $this->ecole->fresh()->note_max);
    }

    public function test_le_decoupage_est_fige_des_qu_une_evaluation_existe(): void
    {
        $s = $this->scolarite($this->ecole);
        $this->actingAs($this->admin)->post(route('admin.evaluations.store'), [
            'classe_id' => $s['classe']->id, 'matiere_id' => $s['matiere']->id, 'annee_scolaire_id' => $s['annee']->id,
            'type' => array_key_first(Evaluation::getTypesForAdmin()), 'nom' => 'Devoir', 'date_evaluation' => '2026-10-10', 'coefficient' => 1, 'bareme' => 20, 'periode' => 'Trimestre 1',
        ])->assertSessionHasNoErrors();

        // Sans enseignant affecté, l'évaluation n'est attribuée à personne
        $this->assertNull(Evaluation::query()->sole()->enseignant_id);

        $this->put(route('admin.etablissement.reglages'), $this->reglages())->assertSessionHasErrorsIn('reglages', ['systeme_periodes']);
        $this->put(route('admin.etablissement.reglages'), $this->reglages(['systeme_periodes' => 'trimestre']))->assertSessionHasNoErrors();
        $this->get(route('admin.etablissement.edit'))->assertOk()->assertSee('Modifiable à la prochaine année scolaire');
    }

    public function test_une_periode_inconnue_est_refusee(): void
    {
        $s = $this->scolarite($this->ecole);
        $this->actingAs($this->admin)->post(route('admin.evaluations.store'), [
            'classe_id' => $s['classe']->id, 'matiere_id' => $s['matiere']->id, 'annee_scolaire_id' => $s['annee']->id,
            'type' => array_key_first(Evaluation::getTypesForAdmin()), 'nom' => 'D', 'date_evaluation' => '2026-10-10', 'coefficient' => 1, 'bareme' => 20, 'periode' => 'Semestre 1',
        ])->assertSessionHasErrors('periode');
    }

    public function test_le_type_controle_existe_et_les_anciens_types_sont_reconnus(): void
    {
        $s = $this->scolarite($this->ecole);
        $this->actingAs($this->admin);
        // Ancienne ligne saisie avec majuscule et accent
        $evaluation = Evaluation::create(['classe_id' => $s['classe']->id, 'matiere_id' => $s['matiere']->id, 'annee_scolaire_id' => $s['annee']->id, 'type' => 'Contrôle', 'nom' => 'C1',
            'date_evaluation' => '2026-10-10', 'coefficient' => 1, 'bareme' => 20, 'periode' => 'Trimestre 1']);

        $this->assertSame('controle', $evaluation->fresh()->type);
        $this->assertSame('Contrôle', $evaluation->fresh()->type_libelle);
        $this->assertArrayHasKey('controle', Evaluation::getTypesForAdmin());
        $this->assertArrayHasKey('controle', Evaluation::getTypesForEnseignant());

        // Le formulaire présélectionne le type et l'enregistrement est accepté
        $this->get(route('admin.evaluations.edit', $evaluation))->assertOk()->assertSee('value="controle" required checked', false);
        $this->put(route('admin.evaluations.update', $evaluation), [
            'classe_id' => $s['classe']->id, 'matiere_id' => $s['matiere']->id, 'annee_scolaire_id' => $s['annee']->id,
            'type' => 'controle', 'nom' => 'C1 bis', 'date_evaluation' => '2026-10-10', 'coefficient' => 1, 'bareme' => 20, 'periode' => 'Trimestre 1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('controle', $evaluation->fresh()->type);
    }

    public function test_bulletin_et_certificat_suivent_les_reglages(): void
    {
        $this->ecole->update(['systeme_periodes' => 'semestre', 'note_max' => 10, 'seuil_passage' => 6]);
        $s = $this->scolarite($this->ecole);
        $this->actingAs($this->admin);
        $evaluation = Evaluation::create(['classe_id' => $s['classe']->id, 'matiere_id' => $s['matiere']->id, 'annee_scolaire_id' => $s['annee']->id, 'type' => 'devoir', 'nom' => 'D',
            'date_evaluation' => '2026-10-10', 'coefficient' => 1, 'bareme' => 10, 'periode' => 'Semestre 1']);
        Note::create(['eleve_id' => $s['eleve']->id, 'evaluation_id' => $evaluation->id, 'note' => 5.5]);
        $bulletin = $this->bulletin($s, 'Semestre 1', 11);

        $this->get(route('admin.bulletins.print', $bulletin))->assertOk()->assertSee('5,50')->assertSee('MOY. Semestre 2')->assertDontSee('11,00')->assertDontSee('Trimestre');

        // 5,5/10 : admis avec un seuil de 5, pas avec un seuil de 6
        $this->assertFalse($bulletin->est_admis);
        $this->assertSame(0, Note::statistiquesSur20()['reussites']);
        $this->ecole->fresh()->update(['seuil_passage' => 5]);
        $this->assertSame(1, Note::statistiquesSur20()['reussites']);
    }

    public function test_tableau_consolide_de_la_plateforme(): void
    {
        $autre = Etablissement::create(['nom' => 'Autre', 'prefixe_matricule' => 'AUT', 'note_max' => 10, 'seuil_passage' => 7]);
        $this->bulletin($this->scolarite($this->ecole, 'A'), 'Trimestre 1', 12);
        app(EtablissementCourant::class)->pour($autre, fn () => $this->bulletin($this->scolarite($autre, 'B'), 'Trimestre 1', 12));

        $super = User::factory()->create();
        $super->forceFill(['etablissement_id' => null])->save();
        $super->assignRole('super_admin');

        $reponse = $this->actingAs($super)->get(route('plateforme.etablissements.index'))->assertOk();
        $this->assertSame(100, $reponse['bilan'][$this->ecole->id]['reussite']);
        $this->assertSame(0, $reponse['bilan'][$autre->id]['reussite']);
        $this->assertSame(50, $reponse['totaux']['reussite']);
        $this->actingAs($this->admin)->get(route('plateforme.etablissements.index'))->assertForbidden();
    }
}
