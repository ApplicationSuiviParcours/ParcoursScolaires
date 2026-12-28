<?php

namespace App\Http\Controllers\Plateforme;

use App\Http\Controllers\Controller;
use App\Models\DemandeDemo;
use Illuminate\Http\Request;

/** Demandes de démonstration reçues par le site, vues par le super administrateur. */
class DemandeDemoController extends Controller
{
    public function index(Request $request)
    {
        $vue = $request->query('vue') === 'traitees' ? 'traitees' : 'a-traiter';

        $demandes = DemandeDemo::query()
            ->when($vue === 'traitees', fn ($q) => $q->whereNotNull('traitee_le'), fn ($q) => $q->whereNull('traitee_le'))
            ->latest()
            ->paginate(\App\Support\Pagination::parPage())
            ->withQueryString();

        $aTraiter = DemandeDemo::whereNull('traitee_le')->count();

        return view('plateforme.demandes', compact('demandes', 'vue', 'aTraiter'));
    }

    public function basculer(DemandeDemo $demande)
    {
        $demande->forceFill(['traitee_le' => $demande->traitee_le ? null : now()])->save();

        return back()->with('success', $demande->traitee_le ? 'Demande marquée comme traitée.' : 'Demande remise à traiter.');
    }
}
