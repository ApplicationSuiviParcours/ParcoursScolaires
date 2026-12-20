<?php

namespace App\Http\Controllers\Finances;

use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

abstract class FinancesController extends Controller
{
    /** Année choisie dans la page, sinon l'année active de l'école. */
    protected function annee(Request $request): AnneeScolaire
    {
        $annee = $request->filled('annee')
            ? AnneeScolaire::query()->findOrFail((int) $request->query('annee'))
            : (AnneeScolaire::query()->where('active', true)->first() ?? AnneeScolaire::query()->orderByDesc('date_debut')->first());

        return $annee ?? throw new HttpResponseException(response()->view('finances.vide'));
    }

    protected function reserverAdministrateur(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403, 'Cette action est réservée à l\'administrateur de l\'école.');
    }
}
