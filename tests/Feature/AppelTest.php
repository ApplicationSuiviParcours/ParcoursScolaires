<?php

namespace Tests\Feature;

use App\Models\{Absence, AnneeScolaire, Appel, Bulletin, Classe, Eleve, EmploiDuTemps, Enseignant, EnseignantMatiereClasse, Etablissement, Inscription, Matiere, Notification, ParentEleve, User};
use App\Services\BulletinDocument;
use App\Support\BilanAbsences;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Appel de classe : site, application, suivi par l'administration, absences sur le bulletin. */
class AppelTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $ecole;
    private AnneeScolaire $annee;
    private Classe $classe;
    private Matiere $maths;
    private User $prof;
    private User $admin;
    private EnseignantMatiereClasse $affectation;
    /** @var array<int, Eleve> */
    private array $eleves = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-13 10:30:00'); // un mercredi

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        app(EtablissementCourant::class)->pour($this->ecole, function () {
            $this->admin = $this->compte('administrateur');
            $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
            $this->classe = Classe::create(['nom' => '6e A', 'niveau' => '6e', 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]);
            $this->maths = Matiere::create(['nom' => 'Maths', 'code' => 'MA', 'coefficient' => 2]);
            $this->prof = $this->compte('enseignant');
            $ens = Enseignant::create($this->identite('E') + ['matricule' => 'ENS-1', 'email' => $this->prof->email, 'specialite' => 'x', 'user_id' => $this->prof->id]);
            $this->affectation = EnseignantMatiereClasse::create(['enseignant_id' => $ens->id, 'matiere_id' => $this->maths->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id]);
            foreach (['A', 'B', 'C'] as $m) {
                $e = Eleve::create($this->identite($m) + ['matricule' => "ELV-$m", 'date_inscription' => '2026-09-01']);
                Inscription::create(['eleve_id' => $e->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id, 'date_inscription' => '2026-09-05', 'statut' => 'inscrit']);
                $this->eleves[] = $e;
            }
            EmploiDuTemps::create(['classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id, 'enseignant_id' => $ens->id, 'annee_scolaire_id' => $this->annee->id, 'jour' => 3, 'heure_debut' => '08:00', 'heure_fin' => '10:00']);
            EmploiDuTemps::create(['classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id, 'enseignant_id' => $ens->id, 'annee_scolaire_id' => $this->annee->id, 'jour' => 3, 'heure_debut' => '14:00', 'heure_fin' => '15:00']);
        });
        $this->prof = $this->prof->fresh();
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

    private function appel(array $absents, string $date = '2027-01-13', string $debut = '08:00', string $fin = '10:00')
    {
        return $this->actingAs($this->prof)->post(route('enseignant.appel.store'), [
            'affectation' => $this->affectation->id, 'date' => $date, 'heure_debut' => $debut, 'heure_fin' => $fin,
            'absents' => array_map(fn ($i) => $this->eleves[$i]->id, $absents),
        ]);
    }

    public function test_appel_de_la_classe_sur_le_site(): void
    {
        $this->actingAs($this->prof)->get(route('enseignant.appel.create'))->assertOk()
            ->assertSee('6e A, Maths')->assertSee('NOMA')->assertSee('NOMC')->assertSee('Appel pas encore fait')
            ->assertSee('value="08:00"', false); // créneau de l'emploi du temps en cours

        $this->appel([0, 2])->assertRedirect()->assertSessionHas('success', fn ($m) => str_contains($m, '2 absences enregistrées'));
        $this->assertSame(2, Absence::query()->count());
        $appel = Appel::query()->sole();
        $this->assertSame(2, $appel->absents);
        $this->assertSame($this->prof->id, $appel->fait_par);

        // Refaire l'appel corrige : C était là finalement
        $this->appel([0])->assertSessionHas('success', fn ($m) => str_contains($m, '1 absence retirée'));
        $this->assertSame([$this->eleves[0]->id], Absence::query()->pluck('eleve_id')->all());
        $this->assertSame(1, Appel::query()->sole()->absents);
        $this->actingAs($this->prof)->get(route('enseignant.appel.create'))->assertSee('Appel fait');
    }

    public function test_tout_le_monde_present_laisse_une_trace(): void
    {
        $this->appel([])->assertSessionHas('success', fn ($m) => str_contains($m, 'Tous les élèves sont présents'));
        $this->assertSame(0, Absence::query()->count());
        $this->assertSame(0, Appel::query()->sole()->absents);
    }

    public function test_rattrapage_limite_aux_sept_derniers_jours(): void
    {
        $this->appel([1], '2027-01-08')->assertSessionHasNoErrors();
        $this->appel([1], '2027-01-05')->assertSessionHasErrors('date');
        $this->appel([1], '2027-01-14')->assertSessionHasErrors('date');
        $this->assertSame(1, Absence::query()->count());
    }

    public function test_une_classe_qui_n_est_pas_la_sienne_est_refusee(): void
    {
        $autre = app(EtablissementCourant::class)->pour($this->ecole, fn () => EnseignantMatiereClasse::create([
            'enseignant_id' => Enseignant::create($this->identite('F') + ['matricule' => 'ENS-2', 'email' => 'f@exemple.test', 'specialite' => 'x'])->id,
            'matiere_id' => $this->maths->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id]));
        $this->actingAs($this->prof)->post(route('enseignant.appel.store'), ['affectation' => $autre->id, 'date' => '2027-01-13', 'heure_debut' => '08:00', 'heure_fin' => '09:00'])->assertForbidden();
    }

    public function test_appel_depuis_l_application_meme_sans_absent(): void
    {
        Sanctum::actingAs($this->prof);
        $base = ['matiere_id' => $this->maths->id, 'date_absence' => '2027-01-13', 'heure_debut' => '14:00', 'heure_fin' => '15:00'];

        $this->postJson('/api/enseignant/absences/bulk', $base + ['classe_id' => $this->classe->id, 'absences' => []])->assertCreated()
            ->assertJson(['enregistrees' => 0]);
        $this->assertSame(0, Appel::query()->sole()->absents);

        // Ancienne version de l'application : sans classe_id, avec des absents
        $this->postJson('/api/enseignant/absences/bulk', $base + ['absences' => [['eleve_id' => $this->eleves[1]->id]]])->assertCreated()->assertJson(['enregistrees' => 1]);
        $this->assertSame(1, Appel::query()->sole()->absents);

        // Hier aussi, mais pas il y a deux semaines
        $this->postJson('/api/enseignant/absences/bulk', ['date_absence' => '2027-01-12'] + $base + ['classe_id' => $this->classe->id, 'absences' => []])->assertCreated();
        $this->postJson('/api/enseignant/absences/bulk', ['date_absence' => '2026-12-30'] + $base + ['classe_id' => $this->classe->id, 'absences' => []])->assertJsonValidationErrors('date_absence');
    }

    public function test_les_parents_sont_prevenus_une_fois(): void
    {
        $user = $this->compte('parent');
        $parent = ParentEleve::create(['email' => $user->email, 'user_id' => $user->id] + $this->identite('P'));
        $this->eleves[0]->parents()->attach($parent->id, ['lien_parental' => 'Parent']);

        $this->appel([0]);
        $this->appel([0]);
        $this->assertSame(1, Notification::query()->where('user_id', $user->id)->count());
    }

    public function test_suivi_des_appels_par_l_administration(): void
    {
        $this->appel([0]);

        $page = $this->actingAs($this->admin)->get(route('admin.appels.index'))->assertOk();
        $cours = $page->viewData('cours');
        $this->assertCount(2, $cours);
        $this->assertSame(['fait', 'a_venir'], $cours->pluck('etat')->all());
        $page->assertSee('Appel fait')->assertSee('1 absent(s)')->assertSee('À venir');

        // L'après-midi passé sans appel : manquant
        $this->travelTo('2027-01-13 16:00:00');
        $this->assertSame(['fait', 'manquant'], $this->get(route('admin.appels.index'))->viewData('cours')->pluck('etat')->all());

        // L'enseignant n'y a pas accès
        $this->actingAs($this->prof)->get(route('admin.appels.index'))->assertForbidden();
    }

    public function test_presences_rapides_de_l_administration_comptent_comme_appel(): void
    {
        $this->actingAs($this->admin)->post(route('admin.presences_rapides.store'), [
            'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id, 'date' => '2027-01-13', 'matiere_id' => $this->maths->id,
            'heure_debut' => '08:00', 'heure_fin' => '10:00', 'eleve_ids_absents' => [$this->eleves[1]->id],
        ])->assertRedirect();
        $this->assertSame(1, Appel::query()->sole()->absents);
        $this->assertSame('fait', $this->get(route('admin.appels.index'))->viewData('cours')->first()['etat']);
    }

    public function test_absences_de_la_periode_sur_le_bulletin(): void
    {
        $e = $this->eleves[0];
        $creer = fn ($date, $debut, $fin, $justifiee) => app(EtablissementCourant::class)->pour($this->ecole, fn () => Absence::create([
            'eleve_id' => $e->id, 'matiere_id' => $this->maths->id, 'date_absence' => $date, 'heure_debut' => $debut, 'heure_fin' => $fin, 'justifiee' => $justifiee, 'annee_scolaire_id' => $this->annee->id]));
        $creer('2026-10-05', '08:00', '10:00', true);   // T1, 2 h justifiées
        $creer('2026-11-10', '14:00', '15:30', false);  // T1, 1,5 h
        $creer('2027-01-11', '08:00', '09:00', false);  // T2

        $t1 = BilanAbsences::pour($e->id, $this->annee, 'Trimestre 1');
        $this->assertSame(['heures' => 3.5, 'justifiees' => 2.0, 'non_justifiees' => 1.5, 'nombre' => 2], $t1);
        $this->assertSame(1.0, BilanAbsences::pour($e->id, $this->annee, 'Trimestre 2')['heures']);
        $this->assertSame(3.5, BilanAbsences::pour($e->id, $this->annee, 'Semestre 1')['heures'] - 1.0);
        $this->assertSame('3,5 h', BilanAbsences::heures(3.5));

        $bulletin = app(EtablissementCourant::class)->pour($this->ecole, fn () => Bulletin::create(['eleve_id' => $e->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id, 'periode' => 'Trimestre 1', 'date_bulletin' => '2026-12-20', 'moyenne_generale' => 12]));
        $html = view('admin.bulletins.print', app(BulletinDocument::class)->donnees($bulletin))->render();
        $this->assertStringContainsString('ABSENCES DE LA PÉRIODE', $html);
        $this->assertStringContainsString('3,5 h', $html);
        $this->assertStringContainsString('1,5 h', $html);
    }

    public function test_tableau_de_bord_administrateur_montre_appels_et_graphiques(): void
    {
        $this->appel([1]); // le cours de 8 h est fait, celui de 14 h est à venir

        $page = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Appels du jour')->assertSee('1 / 2')->assertSee('appels faits')
            ->assertSee('Encaissements par mois')->assertSee('Absences par mois')->assertSee('Répartition des notes')
            ->assertSee('Filles et garçons')->assertSee('Tarifs de l&#039;année à saisir', false)
            ->assertDontSee('est terminée depuis');

        // Tous les enseignants ont un mot de passe provisoire tant qu'ils ne l'ont pas changé
        $this->prof->forceFill(['must_change_password' => true])->save();
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('Enseignants avec un mot de passe provisoire');

        // Après 15 h, le cours de 14 h sans appel est signalé dans « À faire »
        $this->travelTo('2027-01-13 16:00:00');
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('Appels pas encore faits aujourd&#039;hui', false);

        // Année finie : alerte, et plus d'appels attendus
        $this->travelTo('2027-07-05 09:00:00');
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('est terminée depuis le 30/06/2027')->assertSee('Pas d&#039;appel attendu', false);
    }

    public function test_tableau_de_bord_enseignant_cours_du_jour_avec_appel(): void
    {
        $page = $this->actingAs($this->prof)->get(route('enseignant.dashboard'))->assertOk()
            ->assertSee(route('enseignant.appel.create'), false)
            ->assertSee('Appels aujourd&#039;hui', false)->assertSee('0 / 2');
        // Le cours de 8 h (fini, sans appel) propose de faire l'appel sur le bon créneau
        $page->assertSee(e(route('enseignant.appel.create', ['affectation' => $this->affectation->id, 'debut' => '08:00', 'fin' => '10:00'])), false)
            ->assertSee('À venir')->assertSee('1 appel en retard');

        $this->appel([]);
        $this->actingAs($this->prof)->get(route('enseignant.dashboard'))->assertSee('Appel fait')->assertSee('1 / 2');

        // Ses classes comptent aussi celles de son emploi du temps
        $this->assertSame(1, $this->actingAs($this->prof)->get(route('enseignant.dashboard'))->viewData('classesCount'));
    }
}
