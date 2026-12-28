<?php

namespace Tests\Feature;

use App\Models\{Absence, AnneeScolaire, Bulletin, Classe, Eleve, EleveParent, Etablissement, Evaluation, Inscription, Matiere, Note, Notification, ParentEleve, User};
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Messages, tableau d'honneur, relevé de notes et calendrier des absences. */
class ModulesSecondairesTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $ecole;
    private Etablissement $autreEcole;
    private AnneeScolaire $annee;
    private AnneeScolaire $anneePassee;
    private Classe $classeA;
    private Classe $classeB;
    private Matiere $maths;
    private User $admin;
    private User $prof;
    /** @var array<int, Eleve> */
    private array $eleves = [];
    /** @var array<int, User> parents de l'école : [0] parent en 6e A, [1] parent en 6e B */
    private array $parents = [];
    private User $parentAutreEcole;
    private string $periode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-13 10:30:00');

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        $this->periode = $this->ecole->periodes()[0];

        app(EtablissementCourant::class)->pour($this->ecole, function () {
            $this->admin = $this->compte('administrateur');
            $this->prof = $this->compte('enseignant');
            $this->anneePassee = AnneeScolaire::create(['nom' => '2025-2026', 'date_debut' => '2025-09-01', 'date_fin' => '2026-06-30', 'active' => false]);
            $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
            $this->classeA = Classe::create(['nom' => '6e A', 'niveau' => '6e', 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]);
            $this->classeB = Classe::create(['nom' => '6e B', 'niveau' => '6e', 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]);
            $this->maths = Matiere::create(['nom' => 'Maths', 'code' => 'MA', 'coefficient' => 2]);

            foreach (['A', 'B', 'C', 'D'] as $i => $m) {
                $eleve = Eleve::create($this->identite($m) + ['matricule' => "ELV-$m", 'date_inscription' => '2026-09-01']);
                $classe = $i < 3 ? $this->classeA : $this->classeB;
                Inscription::create(['eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $this->annee->id, 'date_inscription' => '2026-09-05', 'statut' => 'inscrit']);
                $this->eleves[] = $eleve;
            }
            $this->parents[] = $this->parentDe($this->eleves[0], 'PAR-1');
            $this->parents[] = $this->parentDe($this->eleves[3], 'PAR-2');
        });

        $this->autreEcole = Etablissement::create(['nom' => 'École voisine (exemple fictif)', 'prefixe_matricule' => 'VOI']);
        app(EtablissementCourant::class)->pour($this->autreEcole, function () {
            $this->parentAutreEcole = $this->compte('parent');
            $this->compte('enseignant');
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
        return ['nom' => "Nom$m", 'prenom' => "Prenom$m", 'genre' => 'm', 'date_naissance' => '2014-01-01', 'lieu_naissance' => 'X', 'adresse' => 'Y', 'telephone' => '1', 'statut' => true];
    }

    private function parentDe(Eleve $eleve, string $matricule): User
    {
        $user = $this->compte('parent');
        $parent = ParentEleve::create(['user_id' => $user->id, 'matricule' => $matricule, 'nom' => 'Parent', 'prenom' => $matricule, 'genre' => 'f', 'telephone' => '2', 'adresse' => 'Y', 'profession' => 'X', 'statut' => true]);
        EleveParent::create(['eleve_id' => $eleve->id, 'parent_eleve_id' => $parent->id, 'lien_parental' => 'mere']);

        return $user;
    }

    private function message(array $donnees)
    {
        return $this->actingAs($this->admin)->post(route('admin.messages.send'), $donnees + ['titre' => 'Réunion', 'message' => 'Réunion des parents vendredi.', 'type' => 'info']);
    }

    private function notificationsDe(User $user): int
    {
        return Notification::withoutGlobalScopes()->where('user_id', $user->id)->count();
    }

    // ---------- Messages ----------

    public function test_message_a_tous_les_parents_reste_dans_l_ecole(): void
    {
        $this->message(['destinataire' => 'tous_parents'])->assertSessionHas('success', fn ($m) => str_contains($m, '(2 destinataire(s))'));

        $this->assertSame(1, $this->notificationsDe($this->parents[0]));
        $this->assertSame(1, $this->notificationsDe($this->parents[1]));
        $this->assertSame(0, $this->notificationsDe($this->parentAutreEcole));
    }

    public function test_message_a_tous_les_enseignants_de_l_ecole(): void
    {
        $this->message(['destinataire' => 'tous_enseignants'])->assertSessionHas('success', fn ($m) => str_contains($m, '(1 destinataire(s))'));
        $this->assertSame(1, $this->notificationsDe($this->prof));
        $this->assertSame(1, Notification::withoutGlobalScopes()->count());
    }

    public function test_message_aux_parents_d_une_classe(): void
    {
        $this->message(['destinataire' => 'classe', 'classe_id' => $this->classeA->id])->assertSessionHas('success');

        $this->assertSame(1, $this->notificationsDe($this->parents[0]));
        $this->assertSame(0, $this->notificationsDe($this->parents[1])); // son enfant est en 6e B
    }

    public function test_message_a_une_personne_et_jamais_a_une_autre_ecole(): void
    {
        $this->message(['destinataire' => 'utilisateur', 'user_id' => $this->prof->id])->assertSessionHas('success');
        $this->assertSame(1, $this->notificationsDe($this->prof));

        $this->message(['destinataire' => 'utilisateur', 'user_id' => $this->parentAutreEcole->id])->assertSessionHasErrors('user_id');
        $this->assertSame(0, $this->notificationsDe($this->parentAutreEcole));
    }

    public function test_message_incomplet_refuse(): void
    {
        $this->actingAs($this->admin)->post(route('admin.messages.send'), ['destinataire' => 'classe', 'type' => 'info'])
            ->assertSessionHasErrors(['titre', 'message', 'classe_id']);
        $this->assertSame(0, Notification::withoutGlobalScopes()->count());
    }

    public function test_historique_des_messages_de_l_ecole_seulement(): void
    {
        $this->message(['destinataire' => 'tous_parents', 'titre' => 'Sortie au musée']);
        app(EtablissementCourant::class)->pour($this->autreEcole, fn () => Notification::create(['user_id' => $this->parentAutreEcole->id, 'type' => 'info', 'title' => 'Message de l\'autre école', 'message' => 'x', 'read' => false]));

        $this->actingAs($this->admin)->get(route('admin.messages.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.messages.historique'))->assertOk()
            ->assertSee('Sortie au musée')->assertDontSee('Message de l&#039;autre école', false);
        $this->actingAs($this->admin)->get(route('admin.messages.historique', ['search' => 'introuvable']))->assertOk()->assertDontSee('Sortie au musée');
    }

    public function test_messages_reserves_a_l_administration(): void
    {
        $this->actingAs($this->prof)->get(route('admin.messages.index'))->assertForbidden();
        $this->actingAs($this->prof)->post(route('admin.messages.send'), ['destinataire' => 'tous_parents', 'titre' => 'x', 'message' => 'x', 'type' => 'info'])->assertForbidden();
        $this->assertSame(0, Notification::withoutGlobalScopes()->count());
    }

    // ---------- Tableau d'honneur ----------

    private function bulletins(): void
    {
        foreach ([[0, 12.5, 2], [1, 15.25, 1], [2, null, null]] as [$i, $moyenne, $rang]) {
            Bulletin::create(['eleve_id' => $this->eleves[$i]->id, 'classe_id' => $this->classeA->id, 'annee_scolaire_id' => $this->annee->id,
                'periode' => $this->periode, 'moyenne_generale' => $moyenne, 'rang' => $rang, 'effectif_classe' => 3, 'status' => 'publie', 'date_bulletin' => '2026-12-20']);
        }
    }

    public function test_tableau_d_honneur_classe_par_moyenne(): void
    {
        $this->bulletins();
        $filtres = ['classe_id' => $this->classeA->id, 'annee_scolaire_id' => $this->annee->id, 'periode' => $this->periode];

        $tableau = $this->actingAs($this->admin)->get(route('admin.tableau_honneur.index', $filtres))->assertOk()->viewData('tableau');
        // Le bulletin sans moyenne n'est pas classé (avant, il passait en tête)
        $this->assertSame([$this->eleves[1]->id, $this->eleves[0]->id], $tableau->pluck('eleve_id')->all());

        $this->assertCount(1, $this->get(route('admin.tableau_honneur.index', $filtres + ['top' => 1]))->viewData('tableau'));
        $this->assertCount(2, $this->get(route('admin.tableau_honneur.index', $filtres + ['top' => -1]))->viewData('tableau'));
        $this->assertCount(2, $this->get(route('admin.tableau_honneur.index', $filtres + ['periode' => 'inconnue']))->viewData('tableau'));

        $this->get(route('admin.tableau_honneur.print', $filtres))->assertOk()->assertSee('NOMB')->assertDontSee('NOMC');
    }

    public function test_tableau_d_honneur_sans_filtre_et_reserve_a_l_administration(): void
    {
        $this->bulletins();
        $this->actingAs($this->admin)->get(route('admin.tableau_honneur.index'))->assertOk()->assertViewHas('tableau', fn ($t) => $t->isEmpty());
        $this->actingAs($this->prof)->get(route('admin.tableau_honneur.index'))->assertForbidden();
    }

    // ---------- Relevé de notes ----------

    private function note(AnneeScolaire $annee, string $nom, float $valeur): void
    {
        $evaluation = Evaluation::create(['classe_id' => $this->classeA->id, 'matiere_id' => $this->maths->id, 'annee_scolaire_id' => $annee->id, 'type' => 'devoir',
            'nom' => $nom, 'date_evaluation' => $annee->date_debut->copy()->addMonth(), 'bareme' => 20, 'coefficient' => 1, 'periode' => $this->periode]);
        Note::create(['eleve_id' => $this->eleves[0]->id, 'evaluation_id' => $evaluation->id, 'note' => $valeur]);
    }

    public function test_releve_de_notes_d_une_seule_annee(): void
    {
        $this->note($this->annee, 'Devoir de cette année', 14);
        $this->note($this->anneePassee, 'Devoir de l\'an dernier', 6);

        // Par défaut l'année active : la note de l'an dernier n'est plus mélangée
        $this->actingAs($this->admin)->get(route('admin.eleves.releve-notes', $this->eleves[0]))->assertOk()
            ->assertSee('Devoir de cette année')->assertDontSee('Devoir de l&#039;an dernier', false)
            ->assertSee('2026-2027')->assertViewHas('moyenne', fn ($m) => abs($m - 14) < 0.01);

        $this->get(route('admin.eleves.releve-notes', [$this->eleves[0], 'annee_scolaire_id' => $this->anneePassee->id]))->assertOk()
            ->assertSee('Devoir de l&#039;an dernier', false)->assertDontSee('Devoir de cette année');

        $pdf = $this->get(route('admin.eleves.releve-notes-pdf', [$this->eleves[0], 'periode' => $this->periode]));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
    }

    // ---------- Calendrier des absences ----------

    public function test_calendrier_des_absences_du_mois(): void
    {
        Absence::create(['eleve_id' => $this->eleves[0]->id, 'matiere_id' => $this->maths->id, 'annee_scolaire_id' => $this->annee->id,
            'date_absence' => '2027-01-11', 'heure_debut' => '08:00', 'heure_fin' => '10:00', 'motif' => 'Maladie', 'justifiee' => false]);

        $this->actingAs($this->admin)->get(route('admin.eleves.calendrier-absences', $this->eleves[0]))->assertOk()
            ->assertSee('1 absence(s) ce mois');
        $this->get(route('admin.eleves.calendrier-absences', [$this->eleves[0], 'mois' => 12, 'annee' => 2026]))->assertOk()
            ->assertSee('0 absence(s) ce mois');

        // Une adresse trafiquée ne fait plus planter la page : retour au mois en cours
        foreach ([['mois' => 'abc'], ['mois' => 13], ['annee' => 'x'], ['mois' => -2, 'annee' => 99999]] as $filtre) {
            $this->get(route('admin.eleves.calendrier-absences', [$this->eleves[0]] + $filtre))->assertOk()->assertSee('1 absence(s) ce mois');
        }
    }

    public function test_eleve_d_une_autre_ecole_introuvable(): void
    {
        $autre = app(EtablissementCourant::class)->pour($this->autreEcole, fn () => Eleve::create($this->identite('Z') + ['matricule' => 'VOI-1', 'date_inscription' => '2026-09-01']));

        $this->actingAs($this->admin)->get(route('admin.eleves.releve-notes', $autre))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.eleves.calendrier-absences', $autre))->assertNotFound();
    }
}
