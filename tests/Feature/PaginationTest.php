<?php

namespace Tests\Feature;

use App\Models\{Eleve, Etablissement, User};
use App\Support\EtablissementCourant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Listes du site : 5 lignes par défaut, choix 5 / 10 / 25 / 50 gardé pendant la visite. */
class PaginationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant', 'eleve', 'parent', 'comptable'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->admin = app(EtablissementCourant::class)->pour(Etablissement::query()->sole(), function () {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole('administrateur');

            return $user->fresh();
        });
        $this->actingAs($this->admin);

        foreach (range(1, 12) as $n) {
            Eleve::create(['nom' => sprintf('Eleve%02d', $n), 'prenom' => 'Test', 'genre' => 'm', 'date_naissance' => '2015-01-01', 'lieu_naissance' => 'X', 'adresse' => 'Y', 'matricule' => "P-$n", 'date_inscription' => '2026-09-01', 'statut' => true]);
        }
    }

    public function test_cinq_lignes_par_defaut_et_choix_garde(): void
    {
        $page = $this->get(route('admin.eleves.index'))->assertOk();
        $this->assertSame(5, $page->viewData('eleves')->perPage());
        $page->assertSee('Afficher')->assertSee('1–5', false)->assertSee('par_page=10', false);

        // Le choix est gardé pour la suite de la visite, sur toutes les listes
        $this->assertSame(10, $this->get(route('admin.eleves.index', ['par_page' => 10]))->viewData('eleves')->perPage());
        $this->assertSame(10, $this->get(route('admin.eleves.index'))->viewData('eleves')->perPage());
        $this->assertSame(10, $this->get(route('documents.index'))->viewData('documents')->perPage());

        // Une valeur hors liste est ignorée
        $this->assertSame(10, $this->get(route('admin.eleves.index', ['par_page' => 1000]))->viewData('eleves')->perPage());
    }

    public function test_les_pages_gardent_les_filtres(): void
    {
        $page = $this->get(route('admin.eleves.index', ['search' => 'Eleve']))->assertOk();
        $this->assertStringContainsString('search=Eleve', $page->viewData('eleves')->nextPageUrl());
    }
}
