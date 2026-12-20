<?php

namespace Tests\Feature;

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
use App\Models\ParentEleve;
use App\Models\Bulletin;
use App\Models\User;
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MiseEnLigneTest extends TestCase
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

    public function test_une_inscription_en_double_se_corrige_avant_la_mise_a_jour(): void
    {
        Schema::table('inscriptions', fn ($t) => $t->dropUnique('inscriptions_active_unique'));
        $eleve = $this->eleveA->eleve;
        $eleve->forceFill(['classe_id' => $this->a->id])->save();
        $bonne = \Illuminate\Support\Facades\DB::table('inscriptions')->insertGetId(['eleve_id' => $eleve->id, 'classe_id' => $this->b->id, 'annee_scolaire_id' => $this->annee->id, 'date_inscription' => '2026-09-06', 'statut' => 'inscrit']);

        $this->artisan('inscriptions:doublons')->expectsOutputToContain('1 élève(s)')->assertFailed();
        $this->assertSame(2, Inscription::query()->actives()->where('eleve_id', $eleve->id)->count());
        $this->artisan('inscriptions:doublons', ['--garder' => [9999]])->assertFailed();
        $this->artisan('inscriptions:doublons', ['--garder' => [$bonne]])->assertSuccessful();

        $this->assertSame([$bonne], Inscription::query()->actives()->where('eleve_id', $eleve->id)->pluck('id')->all());
        $this->assertSame($this->b->id, (int) $eleve->fresh()->classe_id);
    }

    public function test_les_bulletins_ne_changent_que_sur_demande(): void
    {
        $evaluation = Evaluation::create(['enseignant_id' => $this->prof->enseignant->id, 'classe_id' => $this->a->id, 'matiere_id' => $this->maths->id, 'annee_scolaire_id' => $this->annee->id,
            'type' => 'devoir', 'nom' => 'D', 'date_evaluation' => today(), 'coefficient' => 1, 'bareme' => 10, 'periode' => 'Trimestre 1']);
        Note::create(['evaluation_id' => $evaluation->id, 'eleve_id' => $this->eleveA->eleve->id, 'note' => 8]);
        $bulletin = fn (User $u, Classe $c) => Bulletin::create(['eleve_id' => $u->eleve->id, 'classe_id' => $c->id, 'annee_scolaire_id' => $this->annee->id, 'periode' => 'Trimestre 1', 'moyenne_generale' => 8, 'date_bulletin' => today(), 'status' => 'publie']);
        $faux = $bulletin($this->eleveA, $this->a);
        $aLaMain = $bulletin($this->eleveB, $this->b);

        $this->artisan('bulletins:recalculer')->expectsOutputToContain('Rien n\'a été modifié')->assertSuccessful();
        $this->assertSame(8.0, $faux->fresh()->moyenne_generale);

        $this->artisan('bulletins:recalculer', ['--appliquer' => true])->assertSuccessful();
        $this->assertSame([16.0, 1, 'publie'], array_values($faux->fresh()->only('moyenne_generale', 'rang', 'status')));
        $this->assertSame(8.0, $aLaMain->fresh()->moyenne_generale);
        array_map('unlink', glob(storage_path('app/bulletins-avant-recalcul-*.json')));
    }
}
