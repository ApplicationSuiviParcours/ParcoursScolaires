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
        $suivi = $appels->suivi($jour, AnneeScolaire::query()->where('active', true)->first());
        $maintenant = now()->format('H:i');
        $etat = fn (array $l) => match (true) {
            (bool) $l['appel'] => 'fait',
            $jour->isFuture() || ($jour->isToday() && $l['debut'] > $maintenant) => 'a_venir',
            $jour->isToday() && $l['fin'] > $maintenant => 'en_cours',
            default => 'manquant',
        };
        $cours = $suivi['cours']->map(fn ($l) => $l + ['etat' => $etat($l)]);

        return view('admin.appels.index', [
            'jour' => $jour,
            'cours' => $cours,
            'autres' => $suivi['autres'],
            'compte' => $cours->countBy('etat')->all() + ['fait' => 0, 'manquant' => 0, 'en_cours' => 0, 'a_venir' => 0],
        ]);
    }
}
