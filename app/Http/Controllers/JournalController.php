<?php

namespace App\Http\Controllers;

use App\Models\Etablissement;
use App\Models\JournalAction;
use App\Services\Journal;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Journal des actions : celui de son école pour un administrateur, celui de toutes pour le super administrateur. */
class JournalController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filtres = $request->validate([
            'action' => 'nullable|string', 'objet' => 'nullable|string', 'ecole' => 'nullable|integer',
            'du' => 'nullable|date', 'au' => 'nullable|date', 'q' => 'nullable|string|max:100',
        ]) + array_fill_keys(['action', 'objet', 'ecole', 'du', 'au', 'q'], null);

        $plateforme = $request->user()->estSuperAdmin();

        return view('journal', [
            'filtres' => $filtres,
            'plateforme' => $plateforme,
            'ecoles' => $plateforme ? Etablissement::query()->orderBy('nom')->pluck('nom', 'id') : collect(),
            'objets' => collect(Journal::OBJETS)->sort()->values(),
            'lignes' => JournalAction::query()->with('etablissement')
                ->when($filtres['action'], fn ($q, $v) => $q->where('action', $v))
                ->when($filtres['objet'], fn ($q, $v) => $q->where('objet', $v))
                ->when($filtres['ecole'], fn ($q, $v) => $q->where('etablissement_id', $v))
                ->when($filtres['du'], fn ($q, $v) => $q->where('created_at', '>=', "$v 00:00:00"))
                ->when($filtres['au'], fn ($q, $v) => $q->where('created_at', '<=', "$v 23:59:59"))
                ->when($filtres['q'], fn ($q, $v) => $q->where(fn ($q) => $q->where('description', 'like', "%$v%")->orWhere('auteur', 'like', "%$v%")))
                ->orderByDesc('created_at')->orderByDesc('id')->paginate(\App\Support\Pagination::parPage())->withQueryString(),
        ]);
    }
}
