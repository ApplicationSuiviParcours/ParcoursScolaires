<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Eleve;
use App\Services\CarteScolaireService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cartes scolaires recto-verso, générées par l'administration de l'école. */
class CarteScolaireController extends Controller
{
    public function __construct(private CarteScolaireService $cartes)
    {
    }

    /** Carte d'un élève, pour l'année scolaire en cours. */
    public function eleve(Request $request, Eleve $eleve): Response|RedirectResponse
    {
        $annee = $this->cartes->anneeEnCours();

        if (!$annee || !$this->cartes->inscription($eleve, $annee)) {
            return back()->with('error', 'Cet élève n\'est pas inscrit pour l\'année scolaire en cours : sa carte ne peut pas être générée.');
        }

        return $this->cartes->pdf(collect([$eleve]), $annee, null, $this->format($request))
            ->download($this->cartes->nomFichier($eleve->matricule ?: $eleve->nom_complet, $annee));
    }

    /** Cartes de tous les élèves inscrits dans une classe. */
    public function classe(Request $request, Classe $classe): Response|RedirectResponse
    {
        $classe->loadMissing('anneeScolaire');
        $eleves = $this->cartes->elevesDeLaClasse($classe);

        if ($eleves->isEmpty() || !$classe->anneeScolaire) {
            return back()->with('error', 'Aucun élève inscrit dans cette classe.');
        }

        return $this->cartes->pdf($eleves, $classe->anneeScolaire, $classe, $this->format($request))
            ->download($this->cartes->nomFichier($classe->nom, $classe->anneeScolaire));
    }

    private function format(Request $request): string
    {
        return array_key_exists((string) $request->query('format'), CarteScolaireService::FORMATS) ? (string) $request->query('format') : 'a4';
    }
}
