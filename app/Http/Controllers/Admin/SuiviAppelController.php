<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Services\AppelService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Pour l'administration : chaque cours du jour, avec son appel fait ou manquant. */
class SuiviAppelController extends Controller
{
    public function index(Request $request, AppelService $appels): View
    {
        $jour = rescue(fn () => $request->filled('date') ? Carbon::createFromFormat('Y-m-d', (string) $request->query('date'))->startOfDay() : null, null, false) ?? today();
        $etats = $appels->etats($jour, AnneeScolaire::query()->where('active', true)->first());

        return view('admin.appels.index', [
            'jour' => $jour,
            'cours' => $etats['cours'],
            'autres' => $etats['autres'],
            'compte' => $etats['compte'],
        ]);
    }
}
