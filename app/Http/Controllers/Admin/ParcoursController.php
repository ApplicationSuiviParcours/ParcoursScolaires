<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\ParcoursAnterieur;
use App\Services\Journal;
use App\Services\ParcoursService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Parcours scolaire côté administration : livret, années faites ailleurs, décisions de fin d'année. */
class ParcoursController extends Controller
{
    public function __construct(private ParcoursService $parcours)
    {
    }

    public function livret(Eleve $eleve)
    {
        return $this->parcours->pdfLivret($eleve)->download($this->parcours->nomLivret($eleve));
    }

    public function ajouterAnterieur(Request $request, Eleve $eleve)
    {
        $ecole = Etablissement::duDocument($eleve);

        $donnees = $request->validate([
            'annee' => ['required', 'string', 'max:20', 'regex:/(19|20)\d{2}/'],
            'ecole' => 'required|string|max:150',
            'ville' => 'nullable|string|max:100',
            'classe' => 'required|string|max:50',
            'moyenne' => 'nullable|numeric|min:0|max:' . $ecole->note_max,
            'decision' => ['nullable', Rule::in(array_keys(Inscription::DECISIONS))],
            'observation' => 'nullable|string|max:255',
        ], [
            'annee.regex' => "Indiquez l'année scolaire, par exemple 2022-2023.",
        ]);

        // Les moyennes sont gardées sur 20, comme celles des bulletins
        if (isset($donnees['moyenne'])) {
            $donnees['moyenne'] = round($donnees['moyenne'] * 20 / $ecole->note_max, 2);
        }

        $eleve->parcoursAnterieurs()->create($donnees);

        return redirect()->route('admin.eleves.parcours', $eleve)->with('success', 'Année ajoutée au parcours.');
    }

    public function retirerAnterieur(Eleve $eleve, int $anterieur)
    {
        ParcoursAnterieur::where('eleve_id', $eleve->id)->findOrFail($anterieur)->delete();

        return redirect()->route('admin.eleves.parcours', $eleve)->with('success', 'Année retirée du parcours.');
    }

    /** Décisions de fin d'année d'une classe : proposition d'après la moyenne, validation par l'école. */
    public function decisions(Request $request)
    {
        $annees = AnneeScolaire::orderByDesc('date_debut')->get();
        $annee = $annees->firstWhere('id', (int) $request->annee_scolaire_id) ?? $annees->firstWhere('active', true) ?? $annees->first();
        $classes = $annee ? Classe::where('annee_scolaire_id', $annee->id)->orderBy('nom')->get() : collect();
        $classe = $classes->firstWhere('id', (int) $request->classe_id);

        $ecole = Etablissement::courant();
        $lignes = $classe ? $this->lignes($classe, $annee) : collect();

        return view('admin.decisions.index', compact('annees', 'annee', 'classes', 'classe', 'lignes', 'ecole'));
    }

    public function enregistrerDecisions(Request $request, Journal $journal)
    {
        $request->validate([
            'classe_id' => 'required|integer',
            'annee_scolaire_id' => 'required|integer',
            'decisions' => 'required|array',
            'decisions.*.decision' => ['nullable', Rule::in(array_keys(Inscription::DECISIONS))],
            'decisions.*.motif' => 'nullable|string|max:255',
        ]);

        $classe = Classe::findOrFail($request->classe_id);
        $annee = AnneeScolaire::findOrFail($request->annee_scolaire_id);
        $permises = $this->lignes($classe, $annee)->pluck('inscription', 'inscription.id');
        $modifiees = 0;

        DB::transaction(function () use ($request, $permises, $journal, &$modifiees) {
            foreach ($request->input('decisions') as $id => $saisie) {
                $inscription = $permises->get((int) $id);
                if (!$inscription) {
                    continue;
                }

                $decision = ($saisie['decision'] ?? null) ?: null;
                $motif = trim((string) ($saisie['motif'] ?? '')) ?: null;

                if ($inscription->decision === $decision && $inscription->decision_motif === $motif) {
                    continue;
                }

                $avant = $inscription->decision_libelle ?? 'aucune';
                $inscription->forceFill([
                    'decision' => $decision,
                    'decision_motif' => $decision ? $motif : null,
                    'decision_le' => $decision ? now() : null,
                    'decision_par' => $decision ? auth()->id() : null,
                ])->save();
                $modifiees++;

                $eleve = $inscription->eleve;
                $journal->ecrire('decision', $inscription,
                    "{$eleve?->prenom} {$eleve?->nom}, {$inscription->classe?->nom} {$inscription->anneeScolaire?->nom} : $avant → " . ($inscription->decision_libelle ?? 'aucune') . ($motif ? " ($motif)" : ''));
            }
        });

        return redirect()->route('admin.decisions.index', ['annee_scolaire_id' => $annee->id, 'classe_id' => $classe->id])
            ->with('success', $modifiees ? "$modifiees décision(s) enregistrée(s)." : 'Aucun changement.');
    }

    /**
     * Élèves de la classe pour l'année : une ligne par élève, sur son inscription active
     * (ou la dernière), sauf s'il a changé de classe en cours d'année.
     */
    private function lignes(Classe $classe, AnneeScolaire $annee)
    {
        $seuil = Etablissement::courant()->seuil_sur20;

        $inscriptions = Inscription::where('annee_scolaire_id', $annee->id)
            ->whereIn('eleve_id', Inscription::where('classe_id', $classe->id)->where('annee_scolaire_id', $annee->id)->select('eleve_id'))
            ->with(['eleve', 'classe', 'anneeScolaire'])
            ->orderByDesc('id')
            ->get()
            ->groupBy('eleve_id')
            ->map(fn ($liste) => $liste->first(fn ($i) => in_array((string) $i->statut, Inscription::STATUTS_ACTIFS, true)) ?? $liste->first())
            ->filter(fn ($i) => $i->classe_id === $classe->id && $i->eleve);

        $moyennes = Bulletin::where('annee_scolaire_id', $annee->id)
            ->whereIn('eleve_id', $inscriptions->pluck('eleve_id'))
            ->whereNotNull('moyenne_generale')
            ->groupBy('eleve_id')
            ->selectRaw('eleve_id, AVG(moyenne_generale) as moyenne, COUNT(*) as nombre')
            ->get()
            ->keyBy('eleve_id');

        return $inscriptions->map(function (Inscription $i) use ($moyennes, $seuil) {
            $moyenne = isset($moyennes[$i->eleve_id]) ? round((float) $moyennes[$i->eleve_id]->moyenne, 2) : null;

            return [
                'inscription' => $i,
                'eleve' => $i->eleve,
                'moyenne' => $moyenne,
                'bulletins' => (int) ($moyennes[$i->eleve_id]->nombre ?? 0),
                'proposition' => $moyenne === null ? null : ($moyenne >= $seuil ? 'admis' : 'redouble'),
            ];
        })->sortBy(fn ($l) => mb_strtolower($l['eleve']->nom . ' ' . $l['eleve']->prenom))->values();
    }
}
