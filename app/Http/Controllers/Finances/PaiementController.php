<?php

namespace App\Http\Controllers\Finances;

use App\Exports\TableauExport;
use App\Models\Eleve;
use App\Models\Paiement;
use App\Services\BilanFinancier;
use App\Services\EncaissementService;
use App\Support\RecuPdf;
use App\Support\PdfListe;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class PaiementController extends FinancesController
{
    public function __construct(private EncaissementService $encaissement, private BilanFinancier $bilan)
    {
    }

    public function store(Request $request, Eleve $eleve): RedirectResponse
    {
        $annee = $this->annee($request);

        $donnees = $request->validateWithBag('paiement', [
            'montant' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'date_paiement' => ['required', 'date', 'before_or_equal:today', 'after:' . today()->subYears(2)->toDateString()],
            'mode' => ['required', Rule::in(array_keys(Paiement::MODES))],
            'reference' => [Rule::requiredIf(in_array($request->input('mode'), Paiement::MODES_AVEC_REFERENCE, true)), 'nullable', 'string', 'max:100'],
            'payeur' => ['nullable', 'string', 'max:150'],
            'observation' => ['nullable', 'string', 'max:255'],
            'cle_saisie' => ['required', 'uuid'],
        ], [
            'montant.*' => 'Le montant doit être un nombre entier supérieur à zéro.',
            'date_paiement.before_or_equal' => 'La date du paiement ne peut pas être dans le futur.',
            'reference.required' => 'Indiquez la référence de la transaction ou du chèque.',
        ]);
        $donnees['montant'] = (int) $donnees['montant'];

        $paiement = $this->encaissement->encaisser($eleve, $annee->id, $donnees, $request->user(), $request->boolean('avance'));

        return redirect()->route('finances.eleves.show', ['eleve' => $eleve, 'annee' => $annee->id])
            ->with('success', "Paiement enregistré, reçu $paiement->numero.")->with('recu', $paiement->id);
    }

    /** Reçu sur feuille A5, ou ticket pour imprimante de caisse (?format=ticket ou ticket58). */
    public function recu(Request $request, Paiement $paiement)
    {
        $format = (string) $request->query('format', 'a5');

        return RecuPdf::creer($paiement, $format)->stream("recu-$paiement->numero.pdf");
    }

    public function annuler(Request $request, Paiement $paiement): RedirectResponse
    {
        $this->reserverAdministrateur($request);

        $donnees = $request->validateWithBag('annulation', ['motif' => ['required', 'string', 'min:5', 'max:255']], ['motif.*' => 'Expliquez l\'annulation en quelques mots.']);
        $this->encaissement->annuler($paiement, $donnees['motif'], $request->user());

        return back()->with('success', "Paiement $paiement->numero annulé.");
    }

    public function journal(Request $request): View
    {
        $filtres = $this->filtres($request);
        $requete = $this->bilan->journal($filtres);
        $valides = (clone $requete)->reorder()->valides()->withoutEagerLoads();

        return view('finances.journal', [
            'filtres' => $filtres,
            'paiements' => $requete->paginate(\App\Support\Pagination::parPage())->withQueryString(),
            'total' => (int) (clone $valides)->sum('montant'),
            'parMode' => (clone $valides)->toBase()->selectRaw('mode, SUM(montant) as total, COUNT(*) as nombre')->groupBy('mode')->get(),
            'parCaissier' => (clone $valides)->toBase()->selectRaw('caissier, SUM(montant) as total, COUNT(*) as nombre')->groupBy('caissier')->get(),
            'caissiers' => Paiement::query()->distinct()->orderBy('caissier')->pluck('caissier'),
        ]);
    }

    public function exporter(Request $request, string $format)
    {
        $filtres = $this->filtres($request);
        $paiements = $this->bilan->journal($filtres)->reorder('date_paiement')->orderBy('id')->get();
        $nom = "paiements-{$filtres['du']}-{$filtres['au']}";

        if ($format === 'pdf') {
            PdfListe::verifier($paiements->count(), 'Réduisez la période, ou utilisez Excel.');

            return Pdf::loadView('finances.exports.journal', compact('paiements', 'filtres'))->setPaper('a4', 'landscape')->download("$nom.pdf");
        }

        return Excel::download(new TableauExport(
            ['Reçu', 'Date', 'Matricule', 'Élève', 'Montant', 'Mode', 'Référence', 'Payeur', 'Caissier', 'Statut', 'Motif d\'annulation'],
            $paiements->map(fn (Paiement $p) => [
                $p->numero, $p->date_paiement->format('d/m/Y'), (string) $p->eleve?->matricule, $p->eleve?->nom_complet, $p->montant, $p->mode_libelle,
                $p->reference, $p->payeur, $p->caissier, $p->estAnnule() ? 'Annulé' : 'Validé', $p->motif_annulation,
            ])->all()
        ), "$nom.xlsx");
    }

    private function filtres(Request $request): array
    {
        $f = $request->validate([
            'du' => ['nullable', 'date'], 'au' => ['nullable', 'date', 'after_or_equal:du'],
            'mode' => ['nullable', Rule::in(array_keys(Paiement::MODES))], 'caissier' => ['nullable', 'string', 'max:255'],
        ]);

        return ['du' => $f['du'] ?? today()->toDateString(), 'au' => $f['au'] ?? max($f['du'] ?? '', today()->toDateString()), 'mode' => $f['mode'] ?? null, 'caissier' => $f['caissier'] ?? null];
    }
}
