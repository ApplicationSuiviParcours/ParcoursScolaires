<?php

namespace Tests\Feature;

use App\Mail\RelancePaiement;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\FraisEleve;
use App\Models\GrilleTarifaire;
use App\Models\Inscription;
use App\Models\Notification;
use App\Models\Paiement;
use App\Models\ParentEleve;
use App\Models\Reinscription;
use App\Models\TypeFrais;
use App\Models\User;
use App\Services\FraisService;
use App\Support\EtablissementCourant;
use App\Support\NombreEnLettres;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaiementTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $ecole;
    private User $admin;
    private User $comptable;
    private AnneeScolaire $annee;
    private Classe $classe;
    private TypeFrais $scolarite;
    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-20 10:00:00');

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->ecole = Etablissement::query()->sole();
        $this->admin = $this->compte('administrateur');
        $this->comptable = $this->compte('comptable');
        $this->actingAs($this->admin);
        $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
        $this->classe = $this->classe('CE1 A', 'CE1');
        $this->scolarite = TypeFrais::create(['nom' => 'Scolarité', 'categorie' => array_key_first(TypeFrais::CATEGORIES), 'obligatoire' => true]);
    }

    private function compte(string $role, ?Etablissement $ecole = null): User
    {
        return app(EtablissementCourant::class)->pour($ecole ?? $this->ecole, function () use ($role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role);

            return $user->fresh();
        });
    }

    private function classe(string $nom, string $niveau): Classe
    {
        return Classe::create(['nom' => $nom, 'niveau' => $niveau, 'capacite' => 30, 'annee_scolaire_id' => $this->annee->id]);
    }

    private function eleve(?Classe $classe = null, array $plus = []): Eleve
    {
        $n = ++$this->n;
        $eleve = Eleve::create($plus + ['nom' => "Nom$n", 'prenom' => 'Un', 'genre' => 'm', 'date_naissance' => '2015-01-01', 'lieu_naissance' => 'X', 'adresse' => 'Y', 'matricule' => "T-$n", 'date_inscription' => '2026-10-01', 'statut' => true]);
        Inscription::create(['eleve_id' => $eleve->id, 'classe_id' => ($classe ?? $this->classe)->id, 'annee_scolaire_id' => $this->annee->id, 'date_inscription' => '2026-09-05', 'statut' => 'inscrit']);

        return $eleve;
    }

    /** Trois tranches : la première est en retard au 20 décembre 2026. */
    private function tarif(array $plus = [], array $montants = [50000, 30000, 20000]): GrilleTarifaire
    {
        $dates = ['2026-10-31', '2027-01-31', '2027-04-30'];
        $this->actingAs($this->admin)->post(route('finances.tarifs.store'), $plus + [
            'annee_scolaire_id' => $this->annee->id, 'type_frais_id' => $this->scolarite->id, 'portee' => 'ecole',
            'echeances' => array_map(fn ($m, $i) => ['libelle' => 'Tranche ' . ($i + 1), 'montant' => $m, 'date_limite' => $dates[$i]], $montants, array_keys($montants)),
        ])->assertSessionHasNoErrors();

        return GrilleTarifaire::query()->latest('id')->first();
    }

    private function verser(Eleve $eleve, int $montant, array $plus = [], ?User $par = null)
    {
        return $this->actingAs($par ?? $this->comptable)->post(route('finances.paiements.store', $eleve), $plus + [
            'montant' => $montant, 'date_paiement' => '2026-12-20', 'mode' => 'especes', 'cle_saisie' => (string) Str::uuid(),
        ]);
    }

    /** Payé par tranche, dans l'ordre. */
    private function payes(Eleve $eleve): array
    {
        return FraisEleve::query()->where('eleve_id', $eleve->id)->orderBy('date_limite')->pluck('montant_paye')->all();
    }

    private function parentDe(Eleve $eleve, bool $compte = true): ?User
    {
        $user = $this->compte('parent');
        $parent = ParentEleve::create(['nom' => 'P', 'prenom' => 'Q', 'genre' => 'f', 'telephone' => '1', 'adresse' => 'A', 'email' => $user->email, 'user_id' => $compte ? $user->id : null, 'statut' => true, 'date_naissance' => '1980-01-01', 'lieu_naissance' => 'X']);
        $eleve->parents()->attach($parent->id, ['lien_parental' => 'Parent']);

        return $user->fresh();
    }

    public function test_les_frais_suivent_l_inscription_et_le_tarif_le_plus_precis(): void
    {
        $avant = $this->eleve();
        $cp = $this->classe('CP A', 'CP');
        $ce1b = $this->classe('CE1 B', 'CE1');
        $this->tarif();
        $this->tarif(['portee' => 'niveau', 'niveau' => 'CE1'], [70000]);
        $this->tarif(['portee' => 'classe', 'classe_id' => $ce1b->id], [90000]);

        $du = fn (Eleve $e) => (int) FraisEleve::query()->where('eleve_id', $e->id)->sum('montant_net');
        $this->assertSame(70000, $du($avant));
        $this->assertSame(100000, $du($this->eleve($cp)));
        $this->assertSame(90000, $du($eleve = $this->eleve($ce1b)));

        // Changement de classe : nouveau tarif, argent déjà versé conservé
        $this->verser($eleve, 60000)->assertSessionHasNoErrors();
        Inscription::query()->where('eleve_id', $eleve->id)->sole()->update(['classe_id' => $cp->id]);
        $this->assertSame([50000, 10000, 0], $this->payes($eleve));
    }

    public function test_versement_partiel_puis_avance(): void
    {
        $this->tarif();
        $eleve = $this->eleve();

        $this->verser($eleve, 60000)->assertSessionHasNoErrors();
        $this->assertSame([50000, 10000, 0], $this->payes($eleve));
        $premier = Paiement::query()->sole();
        $this->assertSame('REC-2026-000001', $premier->numero);
        $this->assertSame(40000, $premier->reste_apres);

        $this->verser($eleve, 50000)->assertSessionHasErrors('montant');
        $this->assertSame(1, Paiement::count());

        $this->verser($eleve, 50000, ['avance' => 1])->assertSessionHasNoErrors();
        $this->assertSame([50000, 30000, 20000], $this->payes($eleve));
        $this->assertSame(10000, app(FraisService::class)->situation($eleve->id, $this->annee->id)['avance']);

        // L'avance sert aux frais ajoutés ensuite
        $this->post(route('finances.eleves.ponctuel', $eleve), ['type_frais_id' => $this->scolarite->id, 'libelle' => 'Livre perdu', 'montant' => 15000, 'date_limite' => '2027-05-30'])->assertSessionHasNoErrors();
        $this->assertSame([50000, 30000, 20000, 10000], $this->payes($eleve));
    }

    public function test_la_fiche_eleve_montre_les_frais_et_mene_a_la_caisse(): void
    {
        $this->tarif();
        $eleve = $this->eleve();
        $this->verser($eleve, 60000)->assertSessionHasNoErrors();

        $caisse = route('finances.eleves.show', ['eleve' => $eleve, 'annee' => $this->annee->id]);
        $this->actingAs($this->admin)->get(route('admin.eleves.show', $eleve))->assertOk()
            ->assertSee('Frais de scolarité')
            ->assertSee($this->ecole->montant(100000))->assertSee($this->ecole->montant(60000))->assertSee($this->ecole->montant(40000))
            ->assertSee($caisse . '#encaisser', false);

        $this->get($caisse)->assertOk()->assertSee('id="encaisser"', false)->assertSee(route('admin.eleves.show', $eleve), false);
        // Le comptable encaisse, mais n'a pas accès à la fiche de l'élève
        $this->actingAs($this->comptable)->get($caisse)->assertOk()->assertDontSee(route('admin.eleves.show', $eleve), false);
    }

    public function test_un_formulaire_envoye_deux_fois_ne_compte_qu_une_fois(): void
    {
        $this->tarif();
        $eleve = $this->eleve();
        $cle = (string) Str::uuid();
        $this->verser($eleve, 10000, ['cle_saisie' => $cle]);
        $this->verser($eleve, 10000, ['cle_saisie' => $cle])->assertSessionHasNoErrors();
        $this->assertSame(1, Paiement::count());
        $this->assertSame([10000, 0, 0], $this->payes($eleve));
    }

    public function test_numeros_de_recu_continus_par_ecole(): void
    {
        $this->tarif();
        $eleve = $this->eleve();
        $this->verser($eleve, 1000);
        $this->verser($eleve, 999999);
        $this->verser($eleve, 2000);
        $this->assertSame(['REC-2026-000001', 'REC-2026-000002'], Paiement::query()->orderBy('id')->pluck('numero')->all());

        $autre = Etablissement::create(['nom' => 'École B', 'prefixe_matricule' => 'EB']);
        $caisse = $this->compte('comptable', $autre);
        app(EtablissementCourant::class)->pour($autre, function () use ($autre) {
            $this->annee = AnneeScolaire::create(['nom' => '2026-2027', 'date_debut' => '2026-09-01', 'date_fin' => '2027-06-30', 'active' => true]);
            $this->classe = $this->classe('CE1 A', 'CE1');
        });
        $autreEleve = app(EtablissementCourant::class)->pour($autre, fn () => $this->eleve());
        $this->verser($autreEleve, 5000, ['avance' => 1], $caisse)->assertSessionHasNoErrors();
        $this->assertSame('REC-2026-000001', Paiement::query()->where('eleve_id', $autreEleve->id)->sole()->numero);

        // Chaque école ne voit que les siens
        $this->get(route('finances.eleves.show', $eleve))->assertNotFound();
        $this->post(route('finances.paiements.store', $eleve), ['montant' => 1])->assertNotFound();
        $this->actingAs($this->comptable)->get(route('finances.paiements.recu', Paiement::withoutGlobalScopes()->where('eleve_id', $autreEleve->id)->sole()->id))->assertNotFound();
        $this->actingAs($this->admin)->post(route('finances.tarifs.store'), ['annee_scolaire_id' => $this->annee->id, 'type_frais_id' => $this->scolarite->id, 'portee' => 'ecole',
            'echeances' => [['libelle' => 'T', 'montant' => 1, 'date_limite' => '2027-01-01']]])->assertSessionHasErrors('annee_scolaire_id');
    }

    public function test_annulation_reservee_a_l_administrateur_et_tracee(): void
    {
        $this->tarif();
        $eleve = $this->eleve();
        $this->verser($eleve, 50000);
        $this->verser($eleve, 30000);
        $paiement = Paiement::query()->orderBy('id')->first();

        $this->patch(route('finances.paiements.annuler', $paiement), ['motif' => 'Erreur de saisie'])->assertForbidden();
        $this->actingAs($this->admin)->patch(route('finances.paiements.annuler', $paiement), ['motif' => ''])->assertSessionHasErrorsIn('annulation', 'motif');
        $this->patch(route('finances.paiements.annuler', $paiement), ['motif' => 'Erreur de saisie'])->assertSessionHasNoErrors();

        // Le versement restant couvre la tranche la plus ancienne
        $this->assertSame([30000, 0, 0], $this->payes($eleve));
        $this->assertSame('annule', $paiement->fresh()->statut);
        $this->verser($eleve, 1000);
        $this->assertSame('REC-2026-000003', Paiement::query()->latest('id')->first()->numero);

        $this->assertThrows(fn () => $paiement->fresh()->delete(), \LogicException::class);
        $this->assertThrows(fn () => $paiement->fresh()->update(['montant' => 1]), \LogicException::class);
        $this->assertThrows(fn () => $eleve->fresh()->delete(), \Exception::class, 'paiements enregistrés');
    }

    public function test_reductions(): void
    {
        $this->tarif();
        $eleve = $this->eleve();
        $this->verser($eleve, 50000);
        $tranche = FraisEleve::query()->where('eleve_id', $eleve->id)->orderBy('date_limite')->first();

        $this->put(route('finances.frais.reduire', $tranche), ['reduction' => 10000, 'motif_reduction' => 'Fratrie'])->assertForbidden();
        $this->actingAs($this->admin)->put(route('finances.frais.reduire', $tranche), ['reduction' => 60000, 'motif_reduction' => 'x'])->assertSessionHasErrorsIn('reduction', 'reduction');
        $this->put(route('finances.frais.reduire', $tranche), ['reduction' => 10000])->assertSessionHasErrorsIn('reduction', 'motif_reduction');
        $this->put(route('finances.frais.reduire', $tranche), ['reduction' => 10000, 'motif_reduction' => 'Fratrie'])->assertSessionHasNoErrors();

        // Le trop-perçu passe à la tranche suivante
        $this->assertSame([40000, 10000, 0], $this->payes($eleve));
        $this->put(route('finances.frais.reduire', $tranche), ['reduction' => 50000, 'motif_reduction' => 'Bourse']);
        $this->assertSame('exonere', $tranche->fresh()->statut);
        $this->assertSame([0, 30000, 20000], $this->payes($eleve));
    }

    public function test_modifier_un_tarif_garde_l_argent_les_reductions_et_les_frais_ponctuels(): void
    {
        $grille = $this->tarif();
        $eleve = $this->eleve();
        $this->verser($eleve, 80000);
        $this->post(route('finances.eleves.ponctuel', $eleve), ['type_frais_id' => $this->scolarite->id, 'libelle' => 'Livre perdu', 'montant' => 5000, 'date_limite' => '2027-06-01']);

        $this->actingAs($this->admin)->put(route('finances.tarifs.update', $grille), ['annee_scolaire_id' => $this->annee->id, 'type_frais_id' => $this->scolarite->id, 'portee' => 'ecole',
            'echeances' => [['libelle' => 'A', 'montant' => 60000, 'date_limite' => '2026-10-31'], ['libelle' => 'B', 'montant' => 60000, 'date_limite' => '2027-02-28']]])->assertSessionHasNoErrors();
        $this->assertSame([60000, 20000, 0], $this->payes($eleve));

        $this->delete(route('finances.tarifs.destroy', $grille))->assertSessionHas('error');
        $this->assertSame(1, GrilleTarifaire::count());
        $this->get(route('finances.tarifs.edit', $grille))->assertOk();
    }

    public function test_frais_facultatif(): void
    {
        $cantine = TypeFrais::create(['nom' => 'Cantine', 'categorie' => array_key_last(TypeFrais::CATEGORIES), 'obligatoire' => false]);
        $eleve = $this->eleve();
        $this->tarif(['type_frais_id' => $cantine->id], [12000]);
        $this->assertSame([], $this->payes($eleve));

        $this->actingAs($this->comptable)->post(route('finances.eleves.souscrire', $eleve), ['type_frais_id' => $cantine->id])->assertSessionHasNoErrors();
        $this->post(route('finances.eleves.souscrire', $eleve), ['type_frais_id' => $cantine->id])->assertSessionHasErrors('type_frais_id');
        $frais = FraisEleve::query()->sole();
        $this->verser($eleve, 2000);
        $this->delete(route('finances.frais.retirer', $frais))->assertSessionHasErrors('frais');
        $this->assertSame(1, FraisEleve::count());
    }

    public function test_toutes_les_pages_s_affichent_et_restent_fermees_aux_autres(): void
    {
        $this->tarif();
        $eleve = $this->eleve();
        $this->verser($eleve, 20000, ['mode' => 'mobile_money', 'reference' => 'MM-1', 'payeur' => 'Tante']);
        $paiement = Paiement::query()->sole();
        $urls = [route('finances.tableau'), route('finances.tarifs'), route('finances.tarifs.create'), route('finances.eleves'), route('finances.eleves', ['etat' => 'retard']),
            route('finances.eleves', ['etat' => 'solde']), route('finances.eleves.show', $eleve), route('finances.journal'), route('finances.retards'),
            route('finances.retards.exporter'), route('finances.journal.exporter', 'excel'), route('finances.journal.exporter', 'pdf'), route('finances.paiements.recu', $paiement)];

        foreach ([$this->admin, $this->comptable] as $user) {
            foreach ($urls as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
        $this->get(route('finances.retards'))->assertSee($eleve->nom)->assertSee("30\u{00A0}000");
        $this->get('/admin/notes')->assertForbidden();
        $this->put(route('finances.reglages'), ['bloquer_bulletin' => 1])->assertForbidden();

        foreach (['enseignant', 'eleve', 'parent'] as $role) {
            $user = $this->compte($role);
            foreach ($urls as $url) {
                // L'élève et le parent n'ont plus accès au site : ils sont renvoyés vers l'application
                $role === 'enseignant'
                    ? $this->actingAs($user)->get($url)->assertForbidden()
                    : $this->actingAs($user)->get($url)->assertRedirect(route('application-mobile'));
            }
        }
    }

    public function test_reference_exigee_et_date_future_refusee(): void
    {
        $this->tarif();
        $eleve = $this->eleve();
        $this->verser($eleve, 1000, ['mode' => 'cheque'])->assertSessionHasErrorsIn('paiement', 'reference');
        $this->verser($eleve, 1000, ['date_paiement' => '2026-12-21'])->assertSessionHasErrorsIn('paiement', 'date_paiement');
        $this->verser($eleve, -5)->assertSessionHasErrorsIn('paiement', 'montant');
        $this->assertSame(0, Paiement::count());
    }

    public function test_la_famille_voit_seulement_ses_paiements(): void
    {
        $this->tarif();
        $compteEleve = $this->compte('eleve');
        $mien = $this->eleve(null, ['user_id' => $compteEleve->id]);
        $autre = $this->eleve();
        $parent = $this->parentDe($mien);
        $this->verser($mien, 20000);
        $this->verser($autre, 10000);
        [$p1, $p2] = Paiement::query()->orderBy('id')->get()->all();

        Sanctum::actingAs($parent);
        $this->get("/api/parent/eleve/$mien->id/paiements/$p2->id/recu")->assertNotFound();
        $this->assertNotSame(200, $this->get("/api/parent/eleve/$autre->id/paiements/$p2->id/recu")->status());
        $this->getJson("/api/parent/eleve/$mien->id/paiements")->assertOk()->assertJsonPath('totaux.reste', 80000)->assertJsonPath('totaux.retard', 30000)->assertJsonPath('paiements.0.numero', 'REC-2026-000001');
        $this->assertNotSame(200, $this->getJson("/api/parent/eleve/$autre->id/paiements")->status());
        $this->get("/api/parent/eleve/$mien->id/paiements/$p1->id/recu")->assertOk()->assertHeader('content-type', 'application/pdf');
        Sanctum::actingAs($compteEleve);
        $this->getJson('/api/eleve/paiements')->assertOk()->assertJsonPath('totaux.du', 100000)->assertJsonPath('paiements.0.numero', 'REC-2026-000001');
        $this->get("/api/eleve/paiements/$p1->id/recu")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/api/eleve/paiements/$p2->id/recu")->assertNotFound();
    }

    public function test_relances(): void
    {
        Mail::fake();
        $this->tarif();
        $eleve = $this->eleve();
        $parent = $this->parentDe($eleve);

        $this->artisan('paiements:relancer')->assertSuccessful();
        Mail::assertNothingOutgoing();

        $this->actingAs($this->admin)->put(route('finances.reglages'), ['relance_jours' => 60])->assertSessionHasNoErrors();
        $this->artisan('paiements:relancer');
        Mail::assertNothingOutgoing(); // 50 jours de retard seulement

        $this->put(route('finances.reglages'), ['relance_jours' => 7]);
        $this->artisan('paiements:relancer');
        $this->artisan('paiements:relancer'); // jamais deux fois pour la même tranche
        Mail::assertQueued(RelancePaiement::class, 1);
        $this->assertSame(1, Notification::query()->where('user_id', $parent->id)->count());
        Mail::assertQueued(RelancePaiement::class, fn ($m) => str_contains($m->render(), "50\u{00A0}000") || str_contains(html_entity_decode($m->render()), "50\u{00A0}000"));

        $this->actingAs($this->comptable)->post(route('finances.retards.relancer'), ['eleves' => [$eleve->id]])->assertSessionHas('success');
        Mail::assertQueued(RelancePaiement::class, 2);
    }

    public function test_bulletin_et_reinscription_bloques_selon_le_reglage(): void
    {
        $this->tarif();
        $compteEleve = $this->compte('eleve');
        $eleve = $this->eleve(null, ['user_id' => $compteEleve->id]);
        $parent = $this->parentDe($eleve);
        Bulletin::create(['eleve_id' => $eleve->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $this->annee->id, 'periode' => 'Trimestre 1', 'moyenne_generale' => 12, 'date_bulletin' => '2026-12-18', 'status' => 'publie']);
        $suivante = AnneeScolaire::create(['nom' => '2027-2028', 'date_debut' => '2027-09-01', 'date_fin' => '2028-06-30', 'active' => false]);
        $reinscrire = fn () => Reinscription::create(['eleve_id' => $eleve->id, 'classe_id' => $this->classe->id, 'annee_scolaire_id' => $suivante->id, 'date_reinscription' => '2026-12-20', 'statut' => 'en_attente']);
        $voit = function (User $u) { $this->actingAs($u); return Bulletin::query()->count(); };

        $this->assertSame([1, 1], [$voit($parent), $voit($compteEleve)]);

        $this->actingAs($this->admin)->put(route('finances.reglages'), ['bloquer_bulletin' => 1, 'bloquer_reinscription' => 1])->assertSessionHasNoErrors();
        $this->assertSame([0, 0, 1], [$voit($parent), $voit($compteEleve), $voit($this->admin)]);
        Sanctum::actingAs($parent);
        $this->getJson("/api/parent/eleve/$eleve->id/bulletins")->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('blocage', fn ($m) => str_contains($m, 'frais de scolarité sont en retard'));
        Sanctum::actingAs($compteEleve);
        $this->getJson('/api/eleve/bulletins')->assertOk()->assertJsonCount(0, 'bulletins')->assertJsonPath('blocage', fn ($m) => str_contains($m, 'frais de scolarité sont en retard'));
        $this->app['auth']->shouldUse('web');
        $this->actingAs($this->admin);
        $this->assertThrows($reinscrire, \Illuminate\Validation\ValidationException::class);

        $this->verser($eleve, 50000);
        $this->assertSame(1, $voit($parent));
        $this->verser($eleve, 50000);
        $this->actingAs($this->admin);
        $this->assertModelExists($reinscrire());
    }

    public function test_le_comptable_et_le_super_administrateur_se_connectent_par_le_formulaire(): void
    {
        auth()->logout();
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $super = User::factory()->create(['is_active' => true]);
        $super->assignRole('super_admin');
        $entrer = fn (User $u, string $role) => $this->post('/login', ['role' => $role, 'credential' => $u->email, 'password' => 'password']);

        foreach ([$this->comptable, $this->admin, $super] as $user) {
            $entrer($user, 'administrateur')->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }

        $entrer($this->compte('parent'), 'administrateur')->assertSessionHasErrors('credential');
        $this->assertGuest();
    }

    public function test_montants_en_lettres(): void
    {
        foreach ([0 => 'zéro', 21 => 'vingt et un', 71 => 'soixante et onze', 80 => 'quatre-vingts', 81 => 'quatre-vingt-un', 91 => 'quatre-vingt-onze', 100 => 'cent', 200 => 'deux cents', 201 => 'deux cent un',
            1000 => 'mille', 80000 => 'quatre-vingt mille', 200000 => 'deux cent mille', 150500 => 'cent cinquante mille cinq cents', 1000000 => 'un million', 2300000 => 'deux millions trois cent mille'] as $n => $texte) {
            $this->assertSame($texte, NombreEnLettres::convertir($n));
        }
    }

    public function test_recu_a_la_couleur_de_l_ecole_avec_qr_de_verification(): void
    {
        $this->ecole->update(['couleur' => '#0f766e']);
        $this->tarif();
        $eleve = $this->eleve();
        $this->verser($eleve, 50000);
        $paiement = Paiement::query()->sole();

        $html = view('finances.exports.recu', ['paiement' => $paiement, 'classe' => $this->classe, 'ecole' => $this->ecole->fresh()])->render();
        $nuance = 'rgb(' . str_replace(' ', ',', \App\Support\Palette::nuances('#0f766e')[700]) . ')';
        $this->assertStringContainsString("background: $nuance", $html);
        $this->assertStringContainsString('QR code de vérification', $html);
        $this->actingAs($this->comptable)->get(route('finances.paiements.recu', $paiement))->assertOk();

        // La page publique confirme le reçu, sans connexion
        $adresse = \App\Support\VerificationRecu::adresse($paiement);
        auth()->logout();
        $this->get($adresse)->assertOk()->assertSee('Reçu authentique')->assertSee($paiement->numero)->assertSee("50\u{00A0}000")->assertSee('NOM' . $this->n);

        // Une empreinte fausse, ou un autre paiement avec cette empreinte, est refusé
        $this->get(route('recu.verifier', ['paiement' => $paiement->id, 'empreinte' => str_repeat('0', 16)]))->assertOk()->assertSee('Reçu non reconnu')->assertDontSee($paiement->numero);
        $this->verser($eleve, 1000);
        $autre = Paiement::query()->latest('id')->first();
        auth()->logout();
        $this->get(str_replace("/recu/{$paiement->id}/", "/recu/{$autre->id}/", $adresse))->assertSee('Reçu non reconnu');

        // Annulé : la page le dit
        $this->actingAs($this->admin)->patch(route('finances.paiements.annuler', $paiement), ['motif' => 'Erreur de saisie']);
        auth()->logout();
        $this->get($adresse)->assertSee('Reçu annulé');
    }

    public function test_ticket_pour_imprimante_de_caisse(): void
    {
        $this->tarif();
        $eleve = $this->eleve();
        $this->verser($eleve, 50000);
        $paiement = Paiement::query()->sole();

        $this->actingAs($this->comptable)->get(route('finances.eleves.show', $eleve))->assertSee(e(route('finances.paiements.recu', ['paiement' => $paiement, 'format' => 'ticket'])), false);

        foreach (['ticket' => 80, 'ticket58' => 58] as $format => $mm) {
            $pdf = \App\Support\RecuPdf::creer($paiement, $format)->output();
            $this->assertStringStartsWith('%PDF', $pdf);
            $this->assertSame(1, preg_match_all('#/Type\s*/Page[^s]#', $pdf), "$format : une seule bande");
            preg_match('#/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)#', $pdf, $boite);
            $this->assertEqualsWithDelta($mm * 72 / 25.4, (float) $boite[1], 0.5);
            $this->assertGreaterThan(80 * 72 / 25.4, (float) $boite[2]);
            $this->assertLessThan(260 * 72 / 25.4, (float) $boite[2], "$format : longueur ajustée au contenu");
            $this->get(route('finances.paiements.recu', ['paiement' => $paiement, 'format' => $format]))->assertOk()->assertHeader('content-type', 'application/pdf');
        }

        $html = view('finances.exports.ticket', ['paiement' => $paiement, 'classe' => $this->classe, 'ecole' => $this->ecole, 'largeurMm' => 80])->render();
        $this->assertStringContainsString($paiement->numero, $html);
        $this->assertStringContainsString('QR code de vérification', $html);

        // Un format inconnu donne le reçu ordinaire
        $this->get(route('finances.paiements.recu', ['paiement' => $paiement, 'format' => 'autre']))->assertOk();
    }
}
