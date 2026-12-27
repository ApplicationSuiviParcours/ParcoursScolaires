<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Evaluation;
use App\Models\FraisEleve;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\Paiement;
use App\Services\BilanFinancier;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

/**
 * Tableau de bord de l'administrateur : l'essentiel de l'école en un coup d'œil,
 * et ce qui attend une action.
 */
class AdminDashboardController extends Controller
{
    public function stats(BilanFinancier $bilan): View
    {
        $annee = AnneeScolaire::active()->first() ?? AnneeScolaire::latest()->first();

        if (! $annee) {
            return view('admin.dashboard-stats', ['annee' => null]);
        }

        $eleves = Inscription::where('annee_scolaire_id', $annee->id)->distinct()->count('eleve_id');
        $debutMois = today()->startOfMonth();

        $absences = Absence::where('annee_scolaire_id', $annee->id);
        $nonJustifiees = (clone $absences)->where('justifiee', false)->count();

        $notes = Note::statistiquesSur20(Note::query()->whereHas('evaluation', fn ($q) => $q->where('annee_scolaire_id', $annee->id)));

        $evaluationsSansNotes = Evaluation::where('annee_scolaire_id', $annee->id)
            ->whereDate('date_evaluation', '<', today())->doesntHave('notes')->count();
        $bulletinsAPublier = Bulletin::where('annee_scolaire_id', $annee->id)->where('status', '!=', 'publie')->count();
        $elevesEnRetard = FraisEleve::query()->enRetard()->where('annee_scolaire_id', $annee->id)->distinct()->count('eleve_id');

        return view('admin.dashboard-stats', [
            'annee' => $annee,
            'eleves' => $eleves,
            'nouveauxMois' => Inscription::where('annee_scolaire_id', $annee->id)->whereDate('date_inscription', '>=', $debutMois)->count(),
            'enseignants' => Enseignant::whereHas('enseignantMatiereClasses', fn ($q) => $q->where('annee_scolaire_id', $annee->id))->count() ?: Enseignant::count(),
            'classes' => Classe::where('annee_scolaire_id', $annee->id)->count(),
            'finances' => $bilan->annee($annee->id),
            'elevesEnRetard' => $elevesEnRetard,
            'absencesMois' => (clone $absences)->whereDate('date_absence', '>=', $debutMois)->count(),
            'nonJustifiees' => $nonJustifiees,
            'notes' => $notes,
            'presenceSemaine' => $this->presenceSemaine($annee->id, $eleves),
            'effectifs' => Classe::where('annee_scolaire_id', $annee->id)
                ->withCount(['inscriptions' => fn ($q) => $q->where('annee_scolaire_id', $annee->id)])
                ->orderByDesc('inscriptions_count')->limit(6)->get(['id', 'nom']),
            'evaluations' => Evaluation::where('annee_scolaire_id', $annee->id)->upcoming()
                ->with(['classe:id,nom', 'matiere:id,nom'])->orderBy('date_evaluation')->limit(5)->get(),
            'inscriptions' => Inscription::where('annee_scolaire_id', $annee->id)->with(['eleve', 'classe:id,nom'])->latest()->limit(5)->get(),
            'paiements' => Paiement::query()->valides()->with('eleve')->latest('id')->limit(5)->get(),
            'aFaire' => array_values(array_filter([
                ['Absences à justifier', $nonJustifiees, route('admin.absences.index')],
                ['Élèves en retard de paiement', $elevesEnRetard, route('finances.retards')],
                ['Évaluations passées sans notes', $evaluationsSansNotes, route('admin.evaluations.index')],
                ['Bulletins pas encore publiés', $bulletinsAPublier, route('admin.bulletins.index')],
            ], fn ($ligne) => $ligne[1] > 0)),
        ]);
    }

    /**
     * Part des élèves présents chaque jour de la semaine en cours (du lundi au samedi).
     * Les jours à venir restent vides.
     *
     * @return array<string, int|null>
     */
    private function presenceSemaine(int $anneeId, int $eleves): array
    {
        $lundi = CarbonImmutable::today()->startOfWeek();
        $absents = Absence::where('annee_scolaire_id', $anneeId)
            ->whereBetween('date_absence', [$lundi->toDateString(), $lundi->addDays(5)->endOfDay()->toDateTimeString()])
            ->get(['eleve_id', 'date_absence'])
            ->groupBy(fn ($a) => $a->date_absence->toDateString())
            ->map(fn ($jour) => $jour->pluck('eleve_id')->unique()->count());

        $semaine = [];
        foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'] as $i => $jour) {
            $date = $lundi->addDays($i);
            $semaine[$jour] = $date->isAfter(today()) || $eleves === 0
                ? null
                : (int) round(100 * ($eleves - min($eleves, $absents[$date->toDateString()] ?? 0)) / $eleves);
        }

        return $semaine;
    }
}
