<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtablissementController extends Controller
{
    /** École de l'utilisateur connecté, pour l'en-tête de l'application mobile. */
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()->etablissement_id, 404);
        $ecole = Etablissement::courant();

        return response()->json([
            'nom' => $ecole->nom, 'sigle' => $ecole->sigle, 'devise' => $ecole->devise, 'ville' => $ecole->ville, 'telephone' => $ecole->telephone, 'email' => $ecole->email,
            'logo' => $ecole->logo ? $ecole->image('logo') : null,
            'monnaie' => $ecole->monnaie, 'periodes' => $ecole->periodes(),
            // Couleur de l'école, en nuances déjà calculées comme sur le site : boutons en clair (600), en sombre (400).
            'couleurs' => [
                'claire' => \App\Support\Palette::hex($ecole->couleurPrincipale(), 600),
                'sombre' => \App\Support\Palette::hex($ecole->couleurPrincipale(), 400),
            ],
        ]);
    }
}
