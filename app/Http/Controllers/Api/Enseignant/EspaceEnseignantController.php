<?php

namespace App\Http\Controllers\Api\Enseignant;

use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Services\CoursService;
use Illuminate\Support\Collection;

/** Ce que partagent les écrans de l'enseignant dans l'application mobile. */
abstract class EspaceEnseignantController extends Controller
{
    protected function enseignant(): Enseignant
    {
        return request()->user()?->enseignant ?? abort(403, 'Aucun profil enseignant n\'est rattaché à ce compte.');
    }

    protected function annee(): AnneeScolaire
    {
        return AnneeScolaire::query()->where('active', true)->first() ?? abort(409, 'Aucune année scolaire n\'est active dans votre établissement.');
    }

    /** Matières et classes confiées à l'enseignant pour l'année en cours. */
    protected function affectations(): Collection
    {
        return app(CoursService::class)->affectations($this->enseignant(), $this->annee()->id);
    }

    /** @return Collection<int, Eleve> élèves inscrits dans la classe, par ordre alphabétique */
    protected function inscrits(int $classeId): Collection
    {
        return Inscription::query()->actives()->where('classe_id', $classeId)->with('eleve')->get()
            ->pluck('eleve')->filter()->unique('id')->sortBy([['nom', 'asc'], ['prenom', 'asc']])->values();
    }

    protected function fiche(Eleve $eleve): array
    {
        return $eleve->only('id', 'nom', 'prenom', 'matricule');
    }
}
