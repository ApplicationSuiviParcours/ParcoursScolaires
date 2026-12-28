<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Appel;
use App\Models\EmploiDuTemps;
use App\Models\Enseignant;
use App\Models\EnseignantMatiereClasse;
use App\Models\Inscription;
use App\Services\AppelService;
use App\Services\CoursService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Appel d'une classe depuis le site : toute la liste, on coche les absents, on peut le refaire pour corriger. */
class AppelController extends Controller
{
    public function __construct(private AppelService $appels)
    {
    }

    public function create(Request $request): View
    {
        [$enseignant, $annee, $affectations] = $this->contexte($request);
        $choisie = $affectations->firstWhere('id', $request->integer('affectation')) ?? $affectations->first();
        $date = $this->date($request->query('date'));
        [$debut, $fin] = $this->creneau($request, $choisie, $date);

        $eleves = $choisie ? Inscription::query()->actives()->where('classe_id', $choisie->classe_id)->with('eleve')->get()
            ->pluck('eleve')->filter()->unique('id')->sortBy([['nom', 'asc'], ['prenom', 'asc']])->values() : collect();
        $absents = $choisie ? $this->appels->absencesDuCreneau($choisie->classe_id, $choisie->matiere_id, $date->toDateString(), $debut, $fin)->pluck('eleve_id')->map(fn ($id) => (int) $id) : collect();
        $fait = $choisie ? Appel::query()->where('classe_id', $choisie->classe_id)->where('matiere_id', $choisie->matiere_id)
            ->whereDate('date', $date->toDateString())->where('heure_debut', $debut . ':00')->first() : null;

        return view('enseignant.appel', [
            'affectations' => $affectations, 'choisie' => $choisie, 'date' => $date, 'debut' => $debut, 'fin' => $fin,
            'eleves' => $eleves, 'absents' => $absents, 'fait' => $fait,
            'premierJour' => now()->subDays(AppelService::JOURS_RATTRAPAGE)->toDateString(),
            'recents' => Appel::query()->where('enseignant_id', $enseignant->id)->whereDate('date', '>=', now()->subDays(AppelService::JOURS_RATTRAPAGE))
                ->with(['classe', 'matiere'])->orderByDesc('date')->orderByDesc('heure_debut')->limit(15)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$enseignant, $annee, $affectations] = $this->contexte($request);
        $donnees = $request->validate([
            'affectation' => ['required', 'integer'],
            'date' => AppelService::regleDate(),
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
            'absents' => ['nullable', 'array', 'max:500'],
            'absents.*' => ['integer'],
        ], AppelService::messagesDate('date') + ['heure_fin.after' => "L'heure de fin doit être après l'heure de début."]);

        $affectation = $affectations->firstWhere('id', (int) $donnees['affectation']) ?? abort(403, "Cette classe ne vous est pas confiée.");
        $resultat = $this->appels->faire($affectation->classe_id, $affectation->matiere_id, $enseignant, $request->user(),
            $donnees['date'], $donnees['heure_debut'], $donnees['heure_fin'], array_map('intval', $donnees['absents'] ?? []), true, $annee);

        return redirect()->route('enseignant.appel.create', ['affectation' => $affectation->id, 'date' => $donnees['date'], 'debut' => $donnees['heure_debut'], 'fin' => $donnees['heure_fin']])
            ->with('success', AppelService::message($resultat));
    }

    /** @return array{0: Enseignant, 1: AnneeScolaire, 2: \Illuminate\Support\Collection<int, EnseignantMatiereClasse>} */
    private function contexte(Request $request): array
    {
        $enseignant = $request->user()->enseignant ?? abort(403, 'Aucun profil enseignant n\'est rattaché à ce compte.');
        $annee = AnneeScolaire::query()->where('active', true)->first() ?? abort(409, "Aucune année scolaire n'est active dans votre établissement.");

        return [$enseignant, $annee, app(CoursService::class)->affectations($enseignant, $annee->id)
            ->sortBy(fn ($a) => $a->classe->nom . ' ' . $a->matiere->nom)->values()];
    }

    private function date(?string $valeur): Carbon
    {
        $date = rescue(fn () => $valeur ? Carbon::createFromFormat('Y-m-d', $valeur)->startOfDay() : null, null, false) ?? today();

        return $date->between(today()->subDays(AppelService::JOURS_RATTRAPAGE), today()) ? $date : today();
    }

    /** Créneau choisi, sinon celui de l'emploi du temps ce jour-là, sinon l'heure en cours. */
    private function creneau(Request $request, ?EnseignantMatiereClasse $choisie, Carbon $date): array
    {
        $heure = fn ($v) => is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : null;
        if (($debut = $heure($request->query('debut'))) && ($fin = $heure($request->query('fin'))) && $fin > $debut) {
            return [$debut, $fin];
        }

        $cours = $choisie ? EmploiDuTemps::query()->where('classe_id', $choisie->classe_id)->where('matiere_id', $choisie->matiere_id)
            ->where('annee_scolaire_id', $choisie->annee_scolaire_id)->where('jour', $date->dayOfWeekIso)->orderBy('heure_debut')->get() : collect();
        $maintenant = $date->isToday() ? now()->format('H:i') : '00:00';
        $h = fn ($c, $champ) => substr((string) $c->getRawOriginal($champ), 0, 5);
        // Le cours en cours, sinon le dernier commencé (appel fait juste après), sinon le prochain.
        $retenu = $cours->first(fn ($c) => $h($c, 'heure_debut') <= $maintenant && $h($c, 'heure_fin') > $maintenant)
            ?? $cours->filter(fn ($c) => $h($c, 'heure_debut') <= $maintenant)->last()
            ?? $cours->first();

        if ($retenu) {
            return [substr((string) $retenu->getRawOriginal('heure_debut'), 0, 5), substr((string) $retenu->getRawOriginal('heure_fin'), 0, 5)];
        }

        $h = min((int) now()->format('H'), 22);

        return [sprintf('%02d:00', $h), sprintf('%02d:00', $h + 1)];
    }
}
