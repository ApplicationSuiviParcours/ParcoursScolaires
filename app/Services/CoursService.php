<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\CoursConsultation;
use App\Models\Enseignant;
use App\Models\EnseignantMatiereClasse;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CoursService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    /** Taille réellement acceptée, en octets : réglage de l'application et limites de PHP. */
    public static function tailleMax(): int
    {
        $limites = [config('cours.taille_max_mo') * 1048576];

        foreach (['upload_max_filesize', 'post_max_size'] as $reglage) {
            $octets = ini_parse_quantity((string) ini_get($reglage) ?: '0');
            if ($octets > 0) {
                $limites[] = $octets;
            }
        }

        return (int) min($limites);
    }

    public static function tailleMaxLisible(): string
    {
        return rtrim(rtrim(number_format(self::tailleMax() / 1048576, 1, ',', ''), '0'), ',') . ' Mo';
    }

    /** Matières et classes confiées à l'enseignant cette année. */
    public function affectations(Enseignant $enseignant, int $anneeId): Collection
    {
        return EnseignantMatiereClasse::query()->where('enseignant_id', $enseignant->id)->where('annee_scolaire_id', $anneeId)
            ->with(['matiere', 'classe'])->get()->filter(fn ($a) => $a->matiere && $a->classe)->values();
    }

    /**
     * @param  array{matiere_id: int|string, classes: array, titre: string, chapitre?: ?string, description?: ?string, periode?: ?string, action: string, publie_le?: ?string}  $donnees
     */
    public function enregistrer(Cours $cours, Enseignant $enseignant, AnneeScolaire $annee, array $donnees, ?UploadedFile $fichier): Cours
    {
        $classes = $this->classesAutorisees($enseignant, $annee->id, (int) $donnees['matiere_id'], $donnees['classes']);
        $nouveau = $fichier ? $this->deposer($fichier, $annee->id) : null;
        $ancien = $cours->fichier_chemin;

        try {
            DB::transaction(function () use ($cours, $enseignant, $annee, $donnees, $classes, $nouveau) {
                $cours->fill([
                    'enseignant_id' => $enseignant->id,
                    'annee_scolaire_id' => $annee->id,
                    'matiere_id' => (int) $donnees['matiere_id'],
                    'chapitre_id' => $this->chapitre($enseignant->id, (int) $donnees['matiere_id'], $annee->id, $donnees['chapitre'] ?? null),
                    'titre' => $donnees['titre'],
                    'description' => $donnees['description'] ?? null,
                    'periode' => $donnees['periode'] ?? null,
                ] + ($nouveau ?? []) + $this->publication($cours, $donnees))->save();

                $cours->classes()->sync($classes);
            });
        } catch (\Throwable $e) {
            if ($nouveau) {
                Storage::disk(Cours::DISQUE)->delete($nouveau['fichier_chemin']);
            }
            throw $e;
        }

        if ($nouveau && $ancien) {
            Storage::disk(Cours::DISQUE)->delete($ancien);
        }

        $this->notifier($cours);

        return $cours;
    }

    /** Copie indépendante, en brouillon, pour d'autres classes ou pour l'année en cours. */
    public function dupliquer(Cours $original, AnneeScolaire $annee, array $classeIds): Cours
    {
        $classes = $this->classesAutorisees($original->enseignant, $annee->id, (int) $original->matiere_id, $classeIds);
        $chemin = $this->chemin($annee->id);

        if (!Storage::disk(Cours::DISQUE)->exists($original->fichier_chemin) || !Storage::disk(Cours::DISQUE)->copy($original->fichier_chemin, $chemin)) {
            throw ValidationException::withMessages(['classes' => 'Le fichier de ce cours est introuvable : il ne peut pas être dupliqué.']);
        }

        try {
            return DB::transaction(function () use ($original, $annee, $classes, $chemin) {
                $copie = $original->replicate(['statut', 'publie_le', 'notifie_le', 'masque_le', 'masque_par', 'masque_motif', 'etablissement_id']);
                $copie->fill([
                    'annee_scolaire_id' => $annee->id, 'statut' => 'brouillon', 'fichier_chemin' => $chemin,
                    'periode' => in_array($original->periode, Etablissement::courant()->periodes(), true) ? $original->periode : null,
                    'chapitre_id' => $this->chapitre((int) $original->enseignant_id, (int) $original->matiere_id, $annee->id, $original->chapitre?->titre),
                ])->save();
                $copie->classes()->sync($classes);

                return $copie;
            });
        } catch (\Throwable $e) {
            Storage::disk(Cours::DISQUE)->delete($chemin);
            throw $e;
        }
    }

    public function supprimer(Cours $cours): void
    {
        $chapitre = $cours->chapitre;
        $cours->delete();
        Storage::disk(Cours::DISQUE)->delete($cours->fichier_chemin);

        if ($chapitre && !$chapitre->cours()->exists()) {
            $chapitre->delete();
        }
    }

    /** Prévient les élèves une seule fois, quand le cours devient visible. */
    public function notifier(Cours $cours): void
    {
        if ($cours->etat !== 'publie' || $cours->notifie_le) {
            return;
        }

        // Une seule exécution l'emporte si la page et la tâche planifiée arrivent ensemble.
        if (!Cours::query()->whereKey($cours->id)->whereNull('notifie_le')->update(['notifie_le' => now()])) {
            return;
        }
        $cours->refresh();

        $eleves = Inscription::query()->actives()->where('annee_scolaire_id', $cours->annee_scolaire_id)
            ->whereIn('classe_id', $cours->classes()->pluck('classes.id'))
            ->with(Etablissement::courant()->cours_notifier_parents ? ['eleve.user', 'eleve.parents.user'] : ['eleve.user'])
            ->get()->pluck('eleve')->filter()->unique('id');

        $titre = "Nouveau cours en {$cours->matiere->nom}";

        foreach ($eleves as $eleve) {
            if ($eleve->user?->is_active) {
                $this->notifications->envoyer($eleve->user, ['type' => 'info', 'title' => $titre, 'message' => $cours->titre, 'link' => route('eleve.cours')]);
            }

            if (Etablissement::courant()->cours_notifier_parents) {
                foreach ($eleve->parents->pluck('user')->filter(fn ($u) => $u?->is_active) as $compte) {
                    $this->notifications->envoyer($compte, ['type' => 'info', 'title' => $titre, 'message' => "$cours->titre ($eleve->prenom)", 'link' => route('parent.enfant.cours', $eleve->id)]);
                }
            }
        }
    }

    /** Envoie le fichier, affiché dans le navigateur ou téléchargé. Les droits ont déjà été vérifiés. */
    public function servir(Cours $cours, User $lecteur, bool $telecharger)
    {
        abort_unless(Storage::disk(Cours::DISQUE)->exists($cours->fichier_chemin), 404, 'Le fichier de ce cours est introuvable.');

        if ($lecteur->isEleve() || $lecteur->isParent()) {
            CoursConsultation::create(['cours_id' => $cours->id, 'user_id' => $lecteur->id, 'type' => $telecharger ? 'telechargement' : 'vue']);
        }

        return Storage::disk(Cours::DISQUE)->response($cours->fichier_chemin, $cours->nom_telechargement, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $telecharger ? 'attachment' : 'inline');
    }

    /** @return array<int, int> */
    private function classesAutorisees(Enseignant $enseignant, int $anneeId, int $matiereId, array $classeIds): array
    {
        $permises = $this->affectations($enseignant, $anneeId)->where('matiere_id', $matiereId)->pluck('classe_id')->map(fn ($id) => (int) $id);
        $demandees = collect($classeIds)->map(fn ($id) => (int) $id)->unique();

        if ($demandees->isEmpty() || $demandees->diff($permises)->isNotEmpty()) {
            throw ValidationException::withMessages(['classes' => 'Choisissez uniquement des classes où vous enseignez cette matière.']);
        }

        return $demandees->values()->all();
    }

    private function chapitre(int $enseignantId, int $matiereId, int $anneeId, ?string $titre): ?int
    {
        if (!($titre = trim((string) $titre))) {
            return null;
        }

        $cle = ['enseignant_id' => $enseignantId, 'matiere_id' => $matiereId, 'annee_scolaire_id' => $anneeId];

        return Chapitre::query()->firstOrCreate($cle + ['titre' => $titre], ['ordre' => 1 + (int) Chapitre::query()->where($cle)->max('ordre')])->id;
    }

    private function publication(Cours $cours, array $donnees): array
    {
        return match ($donnees['action']) {
            'publier' => ['statut' => 'publie', 'publie_le' => $cours->exists && $cours->statut === 'publie' && $cours->publie_le?->isPast() ? $cours->publie_le : now()],
            'programmer' => ['statut' => 'publie', 'publie_le' => $donnees['publie_le']],
            default => ['statut' => 'brouillon', 'publie_le' => null],
        };
    }

    private function deposer(UploadedFile $fichier, int $anneeId): array
    {
        $chemin = $this->chemin($anneeId);

        if (!Storage::disk(Cours::DISQUE)->putFileAs(dirname($chemin), $fichier, basename($chemin))) {
            throw ValidationException::withMessages(['fichier' => 'Le fichier n\'a pas pu être enregistré. Réessayez.']);
        }

        return ['fichier_chemin' => $chemin, 'fichier_nom' => Str::limit($fichier->getClientOriginalName(), 250, ''), 'fichier_taille' => $fichier->getSize()];
    }

    private function chemin(int $anneeId): string
    {
        return Etablissement::courant()->id . "/$anneeId/" . Str::uuid() . '.pdf';
    }
}
