<?php

namespace App\Http\Controllers\Api\Enseignant;

use App\Models\Classe;
use Illuminate\Http\JsonResponse;

class ClasseController extends EspaceEnseignantController
{
    /** Élèves inscrits dans une classe confiée à l'enseignant. */
    public function eleves(int $id): JsonResponse
    {
        abort_unless($this->enseignant()->enseigneEn($id), 403, 'Vous n\'enseignez pas dans cette classe.');

        return response()->json([
            'classe' => Classe::findOrFail($id)->only('id', 'nom'),
            'eleves' => $this->inscrits($id)->map(fn ($e) => $this->fiche($e)),
        ]);
    }
}
