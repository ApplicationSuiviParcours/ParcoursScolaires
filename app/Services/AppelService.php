<?php

namespace App\Services;

use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Appel;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * L'appel d'une classe, le même sur le site et dans l'application :
 * les absents sont enregistrés (parents prévenus) et l'appel lui-même est gardé, même sans absent.
 */
class AppelService
{
    /** Un enseignant peut rattraper l'appel des jours passés, dans cette limite. */
    public const JOURS_RATTRAPAGE = 7;

    public function __construct(private NotificationService $notifications)
    {
    }

    /** Date d'un appel ou d'une absence saisie par un enseignant : aujourd'hui ou un des derniers jours. */
    public static function regleDate(): array
    {
        return ['required', 'date_format:Y-m-d', 'after_or_equal:' . now()->subDays(self::JOURS_RATTRAPAGE)->toDateString(), 'before_or_equal:today'];
    }

    public static function messagesDate(string $champ): array
    {
        return [
            "$champ.after_or_equal" => "L'appel ne peut être rattrapé que pour les " . self::JOURS_RATTRAPAGE . ' derniers jours.',
            "$champ.before_or_equal" => "On ne peut pas faire l'appel d'un jour qui n'est pas encore arrivé.",
        ];
    }

    /** @return Collection<int, int> identifiants des élèves inscrits dans la classe */
    public function eleves(int $classeId): Collection
    {
        return Inscription::query()->actives()->where('classe_id', $classeId)->pluck('eleve_id')->map(fn ($id) => (int) $id)->unique()->values();
    }

    /** Absences déjà notées pour ce créneau (même jour, horaires qui se chevauchent). */
    public function absencesDuCreneau(int $classeId, ?int $matiereId, string $date, string $debut, string $fin): Collection
    {
        return Absence::query()->whereIn('eleve_id', $this->eleves($classeId))->whereDate('date_absence', $date)
            ->when($matiereId, fn ($q) => $q->where('matiere_id', $matiereId), fn ($q) => $q->whereNull('matiere_id'))
            ->get()
            ->filter(fn (Absence $a) => $a->heure_debut->format('H:i') < $fin && ($a->heure_fin?->format('H:i') ?? '24:00') > $debut)
            ->values();
    }

    /**
     * @param  array<int, int|array{eleve_id: int, justifiee?: bool, motif?: ?string}>  $absents
     * @param  bool  $corriger  vrai : un élève décoché n'est plus absent (appel refait) ; faux : on ajoute seulement
     * @return array{appel: Appel, ajoutees: int, retirees: int, deja: int}
     */
    public function faire(int $classeId, ?int $matiereId, ?Enseignant $enseignant, ?User $auteur, string $date, string $debut, string $fin, array $absents, bool $corriger, ?AnneeScolaire $annee = null): array
    {
        $annee ??= AnneeScolaire::query()->where('active', true)->firstOrFail();
        $classe = $this->eleves($classeId);
        $lignes = collect($absents)->map(fn ($a) => is_array($a) ? $a : ['eleve_id' => $a])
            ->filter(fn ($a) => $classe->contains((int) $a['eleve_id']))->keyBy(fn ($a) => (int) $a['eleve_id']);

        [$appel, $creees, $retirees, $deja] = DB::transaction(function () use ($classeId, $matiereId, $enseignant, $auteur, $date, $debut, $fin, $lignes, $corriger, $annee) {
            $existantes = $this->absencesDuCreneau($classeId, $matiereId, $date, $debut, $fin);
            $retirees = 0;

            if ($corriger) {
                foreach ($existantes->reject(fn ($a) => $lignes->has((int) $a->eleve_id)) as $absence) {
                    $absence->delete();
                    $retirees++;
                }
            }

            $dejaNotes = $existantes->pluck('eleve_id')->map(fn ($id) => (int) $id);
            $creees = $lignes->reject(fn ($l, $id) => $dejaNotes->contains($id))->map(fn ($l) => Absence::create([
                'eleve_id' => (int) $l['eleve_id'], 'matiere_id' => $matiereId, 'date_absence' => $date,
                'heure_debut' => $debut, 'heure_fin' => $fin, 'motif' => $l['motif'] ?? null,
                'justifiee' => (bool) ($l['justifiee'] ?? false), 'annee_scolaire_id' => $annee->id,
            ]))->values();

            $appel = Appel::query()->where('classe_id', $classeId)->whereDate('date', $date)->where('heure_debut', $debut . ':00')
                ->when($matiereId, fn ($q) => $q->where('matiere_id', $matiereId), fn ($q) => $q->whereNull('matiere_id'))
                ->first() ?? new Appel(['classe_id' => $classeId, 'matiere_id' => $matiereId, 'date' => $date, 'heure_debut' => $debut . ':00']);
            $appel->fill([
                'annee_scolaire_id' => $annee->id, 'heure_fin' => $fin . ':00', 'enseignant_id' => $enseignant?->id ?? $appel->enseignant_id,
                'fait_par' => $auteur?->id, 'absents' => $this->absencesDuCreneau($classeId, $matiereId, $date, $debut, $fin)->count(),
            ])->save();

            return [$appel, $creees, $retirees, $existantes->count() - $retirees];
        });

        $creees->each(fn (Absence $a) => $this->notifications->notifierParentsDeAbsence($a->load(['eleve', 'matiere'])));

        return ['appel' => $appel, 'ajoutees' => $creees->count(), 'retirees' => $retirees, 'deja' => $deja];
    }

    /** Message de confirmation, le même partout. */
    public static function message(array $resultat): string
    {
        $parties = [];
        if ($resultat['ajoutees']) {
            $parties[] = ($resultat['ajoutees'] > 1 ? "{$resultat['ajoutees']} absences enregistrées" : '1 absence enregistrée') . ', les parents sont prévenus';
        }
        if ($resultat['retirees']) {
            $parties[] = $resultat['retirees'] > 1 ? "{$resultat['retirees']} absences retirées" : '1 absence retirée';
        }
        if (!$parties) {
            $parties[] = $resultat['appel']->absents ? 'Aucun changement' : 'Tous les élèves sont présents';
        }

        return 'Appel enregistré. ' . implode(' ; ', $parties) . '.';
    }

    /**
     * Les cours du jour avec l'état de leur appel : fait, en_cours, a_venir ou manquant.
     *
     * @return array{cours: \Illuminate\Support\Collection, autres: \Illuminate\Support\Collection, compte: array<string, int>}
     */
    public function etats(Carbon $jour, ?AnneeScolaire $annee): array
    {
        $suivi = $this->suivi($jour, $annee);
        $maintenant = now()->format('H:i');
        $etat = fn (array $l) => match (true) {
            (bool) $l['appel'] => 'fait',
            $jour->isFuture() || ($jour->isToday() && $l['debut'] > $maintenant) => 'a_venir',
            $jour->isToday() && $l['fin'] > $maintenant => 'en_cours',
            default => 'manquant',
        };
        $cours = $suivi['cours']->map(fn ($l) => $l + ['etat' => $etat($l)]);

        return [
            'cours' => $cours,
            'autres' => $suivi['autres'],
            'compte' => $cours->countBy('etat')->all() + ['fait' => 0, 'manquant' => 0, 'en_cours' => 0, 'a_venir' => 0],
        ];
    }

    /**
     * Cours prévus à l'emploi du temps ce jour-là, avec l'appel fait (ou non) pour chacun,
     * puis les appels faits hors emploi du temps.
     *
     * @return array{cours: Collection, autres: Collection}
     */
    public function suivi(Carbon $jour, ?AnneeScolaire $annee): array
    {
        if (!$annee) {
            return ['cours' => collect(), 'autres' => collect()];
        }

        $appels = Appel::query()->whereDate('date', $jour->toDateString())->with(['classe', 'matiere', 'enseignant', 'auteur'])->get();
        $utilises = collect();

        $cours = \App\Models\EmploiDuTemps::query()->where('annee_scolaire_id', $annee->id)->where('jour', $jour->dayOfWeekIso)
            ->with(['classe', 'matiere', 'enseignant'])->orderBy('heure_debut')->get()
            ->filter(fn ($c) => $c->classe)
            ->map(function ($c) use ($appels, $utilises) {
                $debut = substr((string) $c->getRawOriginal('heure_debut'), 0, 5);
                $fin = substr((string) $c->getRawOriginal('heure_fin'), 0, 5);
                $appel = $appels->first(fn (Appel $a) => !$utilises->contains($a->id) && $a->classe_id === $c->classe_id
                    && ($a->matiere_id === null || $a->matiere_id === $c->matiere_id)
                    && $a->heure('heure_debut') < $fin && ($a->heure_fin ? $a->heure('heure_fin') : '24:00') > $debut);
                if ($appel) {
                    $utilises->push($appel->id);
                }

                return ['cours' => $c, 'debut' => $debut, 'fin' => $fin, 'appel' => $appel];
            })
            ->sortBy(fn ($l) => $l['debut'] . ' ' . $l['cours']->classe->nom)->values();

        return ['cours' => $cours, 'autres' => $appels->reject(fn ($a) => $utilises->contains($a->id))->sortBy(fn ($a) => $a->heure('heure_debut'))->values()];
    }
}
