<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Support\Cycle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Parcours scolaire d'un élève : une étape par année, ici ou dans une autre école.
 * Seule source des pages élève, parent, administration, de l'API mobile et des PDF.
 */
class ParcoursService
{
    /**
     * @return array{ecole: Etablissement, seuil: float, etapes: Collection, stats: array}
     */
    public function pour(Eleve $eleve): array
    {
        $ecole = Etablissement::duDocument($eleve);
        $seuil = $ecole->seuil_sur20;
        $periodes = $ecole->periodes();

        $bulletins = $eleve->bulletins()->get(['id', 'annee_scolaire_id', 'classe_id', 'periode', 'moyenne_generale', 'rang', 'effectif_classe'])
            ->groupBy('annee_scolaire_id');

        $internes = $this->inscriptionsParAnnee($eleve)->map(function (Inscription $inscription) use ($bulletins, $periodes, $seuil, $ecole) {
            $annee = $inscription->anneeScolaire;
            $liste = $bulletins->get($inscription->annee_scolaire_id, collect());
            $parPeriode = $this->parPeriode($liste, $periodes);
            $moyenne = $this->moyenne($liste);
            $enCours = (bool) $annee?->active && !$inscription->decision;
            $proposition = $moyenne === null ? null : ($moyenne >= $seuil ? 'admis' : 'redouble');

            return [
                'interne' => true,
                'annee' => $annee?->nom,
                'annee_id' => $inscription->annee_scolaire_id,
                'debut' => (int) ($annee?->date_debut?->format('Y') ?? $this->anneeDebut($annee?->nom)),
                'ecole' => $ecole->nom,
                'ville' => $ecole->ville,
                'classe' => $inscription->classe?->nom,
                'classe_id' => $inscription->classe_id,
                'niveau' => $inscription->classe?->niveau,
                'cycle' => Cycle::de($inscription->classe?->niveau, $inscription->classe?->nom),
                'inscription_id' => $inscription->id,
                'date_inscription' => $inscription->date_inscription,
                'statut' => $inscription->statut,
                'observation' => $inscription->observation,
                'redoublant' => (bool) $inscription->est_redoublant,
                'periodes' => $parPeriode,
                'moyenne' => $moyenne,
                'meilleur_rang' => $liste->whereNotNull('rang')->min('rang'),
                'nombre_bulletins' => $liste->count(),
                'en_cours' => $enCours,
                'decision' => $inscription->decision,
                'decision_validee' => (bool) $inscription->decision,
                'decision_libelle' => $this->libelleDecision($inscription->decision, $enCours, $moyenne, $seuil),
                'motif' => $inscription->decision_motif,
                'proposition' => $proposition,
                'certificat' => $this->certificatPossible($inscription->decision, $moyenne, $seuil),
            ];
        });

        $anterieurs = $eleve->parcoursAnterieurs()->get()->map(fn ($a) => [
            'interne' => false,
            'id' => $a->id,
            'annee' => $a->annee,
            'annee_id' => null,
            'debut' => $this->anneeDebut($a->annee),
            'ecole' => $a->ecole,
            'ville' => $a->ville,
            'classe' => $a->classe,
            'classe_id' => null,
            'niveau' => null,
            'cycle' => Cycle::de($a->classe),
            'inscription_id' => null,
            'date_inscription' => null,
            'statut' => null,
            'observation' => $a->observation,
            'redoublant' => $a->decision === 'redouble',
            'periodes' => [],
            'moyenne' => $a->moyenne,
            'meilleur_rang' => null,
            'nombre_bulletins' => 0,
            'en_cours' => false,
            'decision' => $a->decision,
            'decision_validee' => (bool) $a->decision,
            'decision_libelle' => Inscription::DECISIONS[$a->decision] ?? 'Non renseignée',
            'motif' => null,
            'proposition' => null,
            'certificat' => false,
        ]);

        // Du plus récent au plus ancien
        $etapes = $internes->concat($anterieurs)->sortByDesc(fn ($e) => sprintf('%04d-%d', $e['debut'], $e['interne']))->values();

        $moyennesIci = $internes->pluck('moyenne')->filter(fn ($m) => $m !== null);

        return [
            'ecole' => $ecole,
            'seuil' => $seuil,
            'etapes' => $etapes,
            'stats' => [
                'nombre_annees' => $etapes->count(),
                'annees_ici' => $internes->count(),
                'annees_ailleurs' => $anterieurs->count(),
                'premiere_annee' => $etapes->last()['annee'] ?? null,
                'derniere_annee' => $etapes->first()['annee'] ?? null,
                'moyenne_globale' => $moyennesIci->isNotEmpty() ? round($moyennesIci->avg(), 2) : null,
                'total_bulletins' => $internes->sum('nombre_bulletins'),
                'redoublements' => $etapes->where('redoublant', true)->count(),
                'cycles' => $etapes->pluck('cycle')->filter()->unique()->reverse()->values()->all(),
            ],
        ];
    }

    /**
     * Réponse de l'API mobile. Les anciennes clés restent (nombre_annees, moyenne_annuelle, trimestres…)
     * pour les applications déjà installées.
     */
    public function json(Eleve $eleve, string $lienLivret, callable $lienCertificat): array
    {
        $p = $this->pour($eleve);
        $ecole = $p['ecole'];

        return [
            'eleve' => [
                'id' => $eleve->id,
                'nom_complet' => $eleve->nom_complet,
                'matricule' => $eleve->matricule,
                'photo' => $eleve->photo ? asset('storage/' . $eleve->photo) : null,
            ],
            'seuil' => round($p['seuil'], 2),
            'note_max' => (int) $ecole->note_max,
            'livret_url' => $lienLivret,
            'stats' => [
                'nombre_annees' => $p['stats']['nombre_annees'],
                'annees_ailleurs' => $p['stats']['annees_ailleurs'],
                'moyenne_globale' => $p['stats']['moyenne_globale'] ?? 0,
                'total_bulletins' => $p['stats']['total_bulletins'],
                'redoublements' => $p['stats']['redoublements'],
                'cycles' => $p['stats']['cycles'],
            ],
            'historique' => $p['etapes']->map(fn (array $e) => [
                'interne' => $e['interne'],
                'ecole' => $e['ecole'],
                'ville' => $e['ville'],
                'annee_scolaire' => ['id' => $e['annee_id'], 'nom' => $e['annee']],
                'classe' => ['id' => $e['classe_id'], 'nom' => $e['classe'], 'niveau' => $e['niveau']],
                'cycle' => $e['cycle'],
                'date_inscription' => $e['date_inscription']?->format('Y-m-d'),
                'statut' => $e['statut'],
                'observation' => $e['observation'],
                'est_redoublant' => $e['redoublant'],
                'moyenne_annuelle' => $e['moyenne'],
                'en_cours' => $e['en_cours'],
                'decision' => $e['decision'],
                'decision_validee' => $e['decision_validee'],
                'decision_libelle' => $e['decision_libelle'],
                'decision_motif' => $e['motif'],
                'certificat_disponible' => $e['certificat'],
                'certificat_url' => $e['certificat'] ? $lienCertificat($e['annee_id']) : null,
                'trimestres' => (object) $e['periodes'],
            ])->values(),
        ];
    }

    /** Moyenne annuelle sur 20 d'un élève pour une année, d'après ses bulletins visibles. */
    public function moyenneAnnuelle(Eleve $eleve, int $anneeId): ?float
    {
        return $this->moyenne($eleve->bulletins()->where('annee_scolaire_id', $anneeId)->get(['moyenne_generale']));
    }

    /**
     * Données du certificat de réussite, ou message expliquant pourquoi il n'est pas délivré.
     *
     * @return array{eleve: Eleve, anneeScolaire: AnneeScolaire, inscription: Inscription, moyenneAnnee: float, mention: string}|string
     */
    public function certificat(Eleve $eleve, int|string|null $anneeId): array|string
    {
        $anneeScolaire = $anneeId ? AnneeScolaire::find($anneeId) : null;
        $inscription = $anneeScolaire ? $this->inscriptionsParAnnee($eleve)->firstWhere('annee_scolaire_id', $anneeScolaire->id) : null;

        if (!$inscription) {
            return 'Aucune inscription trouvée pour cette année scolaire.';
        }

        $seuil = Etablissement::duDocument($eleve)->seuil_sur20;
        $moyenneAnnee = $this->moyenneAnnuelle($eleve, $anneeScolaire->id);

        if (!$this->certificatPossible($inscription->decision, $moyenneAnnee, $seuil)) {
            return $inscription->decision && $inscription->decision !== 'admis'
                ? "Le certificat de réussite n'est pas délivré : décision de fin d'année « {$inscription->decision_libelle} »."
                : "Le certificat de réussite n'est pas disponible : moyenne annuelle insuffisante ou non calculée.";
        }

        return [
            'eleve' => $eleve,
            'anneeScolaire' => $anneeScolaire,
            'inscription' => $inscription,
            'moyenneAnnee' => $moyenneAnnee,
            'mention' => self::mention($moyenneAnnee),
        ];
    }

    public function pdfCertificat(array $donnees): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('eleve.exports.certificat-pdf', $donnees)->setPaper('A4', 'landscape');
    }

    public function nomCertificat(array $donnees): string
    {
        return str_replace(['/', '\\'], '-', 'certificat_reussite_' . $donnees['eleve']->matricule . '_' . $donnees['anneeScolaire']->nom) . '.pdf';
    }

    /** Livret de parcours : toutes les années, avec en-tête, signature et cachet de l'école. */
    public function pdfLivret(Eleve $eleve): \Barryvdh\DomPDF\PDF
    {
        $eleve->loadMissing('user');

        return Pdf::loadView('parcours.livret', ['eleve' => $eleve] + $this->pour($eleve))->setPaper('A4');
    }

    public function nomLivret(Eleve $eleve): string
    {
        return 'livret_parcours_' . Str::slug($eleve->matricule ?: $eleve->nom_complet) . '.pdf';
    }

    public static function mention(?float $moyenne): string
    {
        return match (true) {
            $moyenne >= 16 => 'Très Bien',
            $moyenne >= 14 => 'Bien',
            $moyenne >= 12 => 'Assez Bien',
            default => 'Passable',
        };
    }

    /** Une inscription par année : l'active si elle existe, sinon la plus récente (changement de classe en cours d'année). */
    public function inscriptionsParAnnee(Eleve $eleve): Collection
    {
        return $eleve->inscriptions()->with(['classe', 'anneeScolaire'])->orderByDesc('id')->get()
            ->groupBy('annee_scolaire_id')
            ->map(fn (Collection $liste) => $liste->first(fn ($i) => in_array((string) $i->statut, Inscription::STATUTS_ACTIFS, true)) ?? $liste->first())
            ->values();
    }

    private function certificatPossible(?string $decision, ?float $moyenne, float $seuil): bool
    {
        return $moyenne !== null && ($decision === 'admis' || ($decision === null && $moyenne >= $seuil));
    }

    private function libelleDecision(?string $decision, bool $enCours, ?float $moyenne, float $seuil): string
    {
        return match (true) {
            $decision !== null => Inscription::DECISIONS[$decision] ?? $decision,
            $enCours => 'Année en cours',
            $moyenne === null => 'Décision non saisie',
            $moyenne >= $seuil => 'Moyenne suffisante',
            default => 'Moyenne insuffisante',
        };
    }

    /** @return array<string, array{moyenne: float|null, rang: int|null, effectif: int|null}|null> */
    private function parPeriode(Collection $bulletins, array $periodes): array
    {
        $resultat = [];

        foreach ($periodes as $i => $libelle) {
            $b = $bulletins->firstWhere('periode', $libelle)
                ?? $bulletins->first(fn (Bulletin $b) => str_ends_with((string) $b->periode, ' ' . ($i + 1)));

            $resultat[$libelle] = $b ? [
                'moyenne' => $b->moyenne_generale !== null ? round($b->moyenne_generale, 2) : null,
                'rang' => $b->rang,
                'effectif' => $b->effectif_classe,
            ] : null;
        }

        return $resultat;
    }

    private function moyenne(Collection $bulletins): ?float
    {
        $moyennes = $bulletins->pluck('moyenne_generale')->filter(fn ($m) => $m !== null);

        return $moyennes->isNotEmpty() ? round($moyennes->avg(), 2) : null;
    }

    private function anneeDebut(?string $annee): int
    {
        return preg_match('/(19|20)\d{2}/', (string) $annee, $m) ? (int) $m[0] : 0;
    }
}
