<?php

namespace App\Http\Middleware;

use App\Models\Absence;
use App\Models\Eleve;
use App\Models\EleveParent;
use App\Models\ParentEleve;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un parent n'accède qu'aux données de ses propres enfants.
 * S'applique à toute route contenant {eleve}, {eleve_id} ou {absence}.
 */
class VerifierEnfantDuParent
{
    public function handle(Request $request, Closure $next): Response
    {
        $eleveIds = [];

        foreach (['eleve', 'eleve_id'] as $parametre) {
            if ($valeur = $request->route($parametre)) {
                $eleveIds[] = $valeur instanceof Eleve ? $valeur->id : (int) $valeur;
            }
        }

        if ($absence = $request->route('absence')) {
            $absence = $absence instanceof Absence ? $absence : Absence::findOrFail($absence);
            $eleveIds[] = $absence->eleve_id;
        }

        if ($eleveIds) {
            $parentId = ParentEleve::query()->where('user_id', $request->user()->id)->value('id');

            foreach ($eleveIds as $eleveId) {
                $estSonEnfant = $parentId && EleveParent::query()
                    ->where('parent_eleve_id', $parentId)
                    ->where('eleve_id', $eleveId)
                    ->exists();

                abort_unless($estSonEnfant, 403, 'Cet élève ne vous est pas associé.');
            }
        }

        return $next($request);
    }
}
