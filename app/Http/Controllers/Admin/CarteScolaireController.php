<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CartePerdue;
use App\Models\Classe;
use App\Models\Eleve;
use App\Services\CarteScolaireService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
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

    /** Cartes des élèves inscrits dans une classe : tous, ou ceux cochés sur la page de choix. */
    public function classe(Request $request, Classe $classe): Response|RedirectResponse
    {
        $classe->loadMissing('anneeScolaire');
        $eleves = $this->cartes->elevesDeLaClasse($classe);

        if ($request->has('eleves')) {
            $choisis = collect((array) $request->query('eleves'))->map(fn ($id) => (int) $id)->all();
            $eleves = $eleves->whereIn('id', $choisis)->values();

            if ($eleves->isEmpty()) {
                return redirect()->route('admin.classes.cartes.choix', $classe)->with('error', 'Cochez au moins un élève.');
            }
        }

        if ($eleves->isEmpty() || !$classe->anneeScolaire) {
            return back()->with('error', 'Aucun élève inscrit dans cette classe.');
        }

        return $this->cartes->pdf($eleves, $classe->anneeScolaire, $classe, $this->format($request))
            ->download($this->cartes->nomFichier($classe->nom, $classe->anneeScolaire));
    }

    /** Page pour cocher les élèves dont il faut imprimer la carte. */
    public function choix(Classe $classe): View|RedirectResponse
    {
        $classe->loadMissing('anneeScolaire');
        $eleves = $this->cartes->elevesDeLaClasse($classe);

        if ($eleves->isEmpty() || !$classe->anneeScolaire) {
            return redirect()->route('admin.classes.show', $classe)->with('error', 'Aucun élève inscrit dans cette classe.');
        }

        $numeros = CartePerdue::query()->where('annee_scolaire_id', $classe->annee_scolaire_id)->whereIn('eleve_id', $eleves->modelKeys())
            ->groupBy('eleve_id')->selectRaw('eleve_id, max(numero) as dernier')->pluck('dernier', 'eleve_id')
            ->map(fn ($dernier) => (int) $dernier + 1);

        return view('cartes.choix', ['classe' => $classe, 'eleves' => $eleves, 'numeros' => $numeros]);
    }

    /** La carte en cours est perdue : elle n'est plus valable au scan, et la nouvelle porte le numéro suivant. */
    public function perdue(Eleve $eleve): RedirectResponse
    {
        $annee = $this->cartes->anneeEnCours();

        if (!$annee || !$this->cartes->inscription($eleve, $annee)) {
            return back()->with('error', 'Cet élève n\'est pas inscrit pour l\'année scolaire en cours.');
        }

        $nouveau = $this->cartes->declarerPerdue($eleve, $annee);

        return back()->with('success', 'La carte n° ' . ($nouveau - 1) . ' n\'est plus valable. Imprimez la nouvelle carte (n° ' . $nouveau . ') depuis le bouton « Carte scolaire ».');
    }

    private function format(Request $request): string
    {
        return array_key_exists((string) $request->query('format'), CarteScolaireService::FORMATS) ? (string) $request->query('format') : 'a4';
    }
}
