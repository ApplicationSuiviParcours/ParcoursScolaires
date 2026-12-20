<?php

namespace App\Http\Controllers\Api\Enseignant;

use App\Models\Absence;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use Illuminate\Http\JsonResponse;

class DashboardController extends EspaceEnseignantController
{
    /** Classes confiées cette année, chiffres et listes utiles aux formulaires. */
    public function index(): JsonResponse
    {
        $enseignant = $this->enseignant();
        $annee = $this->annee();
        $affectations = $this->affectations();
        $effectifs = Inscription::query()->actives()->whereIn('classe_id', $affectations->pluck('classe_id'))
            ->selectRaw('classe_id, count(distinct eleve_id) as total')->groupBy('classe_id')->pluck('total', 'classe_id');
        $evaluations = Evaluation::query()->where('enseignant_id', $enseignant->id)->where('annee_scolaire_id', $annee->id);

        return response()->json([
            'enseignant' => $enseignant->only('id', 'nom', 'prenom'),
            'annee' => $annee->only('id', 'nom'),
            'periodes' => Etablissement::courant()->periodes(),
            'types' => Evaluation::getTypesForEnseignant(),
            'assignments' => $affectations->map(fn ($a) => [
                'matiere_classe_id' => $a->id,
                'classe_id' => $a->classe->id,
                'classe_nom' => $a->classe->nom,
                'classe_nom_complet' => $a->classe->nom_complet,
                'matiere_id' => $a->matiere->id,
                'matiere_nom' => $a->matiere->nom,
                'nb_eleves' => (int) ($effectifs[$a->classe_id] ?? 0),
            ])->values(),
            'stats' => [
                'total_classes' => $affectations->unique('classe_id')->count(),
                'total_eleves' => (int) $effectifs->sum(),
                'total_evaluations' => (clone $evaluations)->count(),
                'evaluations_sans_note' => (clone $evaluations)->whereDate('date_evaluation', '<=', today())->doesntHave('notes')->count(),
                'absences_du_jour' => Absence::query()->desAffectations($affectations)->whereDate('date_absence', today())->count(),
                'total_absences' => Absence::query()->desAffectations($affectations)->count(),
            ],
        ]);
    }
}
