<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Etablissement;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Tableau d'honneur : les élèves d'une classe classés par moyenne, pour une période. */
class TableauHonneurController extends Controller
{
    public function index(Request $request)
    {
        [$classeId, $anneeScolaireId, $periode, $top] = $this->filtres($request);

        return view('admin.tableau_honneur.index', [
            'anneeScolaires' => AnneeScolaire::orderBy('nom', 'desc')->get(),
            'classes' => Classe::query()->when($anneeScolaireId, fn ($q) => $q->where('annee_scolaire_id', $anneeScolaireId))->orderBy('nom')->get(),
            'classeId' => $classeId,
            'anneeScolaireId' => $anneeScolaireId,
            'periode' => $periode,
            'top' => $top,
            'tableau' => $this->classement($classeId, $anneeScolaireId, $periode, $top),
        ]);
    }

    public function print(Request $request)
    {
        [$classeId, $anneeScolaireId, $periode, $top] = $this->filtres($request);

        return view('admin.tableau_honneur.print', [
            'tableau' => $this->classement($classeId, $anneeScolaireId, $periode, $top),
            'classe' => $classeId ? Classe::find($classeId) : null,
            'anneeScolaire' => $anneeScolaireId ? AnneeScolaire::find($anneeScolaireId) : null,
            'periode' => $periode,
            'top' => $top,
        ]);
    }

    /** @return array{0: ?int, 1: ?int, 2: string, 3: ?int} */
    private function filtres(Request $request): array
    {
        $periodes = Etablissement::courant()->periodes();
        $periode = in_array($request->query('periode'), $periodes, true) ? $request->query('periode') : $periodes[0];
        $top = filter_var($request->query('top'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        // L'année active par défaut
        $annee = $request->integer('annee_scolaire_id') ?: AnneeScolaire::query()->where('active', true)->value('id');

        return [$request->integer('classe_id') ?: null, $annee, $periode, $top];
    }

    /** Meilleure moyenne en premier ; un bulletin sans moyenne n'est pas classé. */
    private function classement(?int $classeId, ?int $anneeScolaireId, string $periode, ?int $top): Collection
    {
        if (! $classeId || ! $anneeScolaireId) {
            return collect();
        }

        return Bulletin::with(['eleve', 'classe', 'anneeScolaire'])
            ->where('classe_id', $classeId)
            ->where('annee_scolaire_id', $anneeScolaireId)
            ->where('periode', $periode)
            ->whereNotNull('moyenne_generale')
            ->orderByDesc('moyenne_generale')
            ->orderBy('id')
            ->when($top, fn ($q) => $q->limit($top))
            ->get();
    }
}
