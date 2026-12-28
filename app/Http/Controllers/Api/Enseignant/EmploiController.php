<?php

namespace App\Http\Controllers\Api\Enseignant;

use App\Http\Resources\EmploiDuTempsResource;
use App\Models\EmploiDuTemps;
use Illuminate\Http\JsonResponse;

/** Emploi du temps de l'enseignant connecté, toutes classes confondues, pour l'année active. */
class EmploiController extends EspaceEnseignantController
{
    public function index(): JsonResponse
    {
        $emploi = EmploiDuTemps::query()->where('enseignant_id', $this->enseignant()->id)->where('annee_scolaire_id', $this->annee()->id)
            ->with(['matiere', 'classe', 'enseignant'])->orderBy('jour')->orderBy('heure_debut')->get();

        return response()->json(['emploi' => EmploiDuTempsResource::collection($emploi)]);
    }
}
