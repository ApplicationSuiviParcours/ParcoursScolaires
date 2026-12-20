<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Support de cours en PDF.
 *
 * @property int $id
 * @property int $enseignant_id
 * @property int $matiere_id
 * @property int $annee_scolaire_id
 * @property string $titre
 * @property string $statut brouillon ou publie
 * @property \Illuminate\Support\Carbon|null $publie_le
 * @property \Illuminate\Support\Carbon|null $notifie_le
 * @property \Illuminate\Support\Carbon|null $masque_le
 * @property string $fichier_chemin
 * @property int $fichier_taille
 */
class Cours extends Model
{
    use AppartientAEtablissement;

    public const DISQUE = 'cours';

    public const ETATS = ['brouillon' => 'Brouillon', 'programme' => 'Programmé', 'publie' => 'Publié', 'masque' => 'Masqué par l\'administration'];

    protected $table = 'cours';

    protected $fillable = [
        'enseignant_id', 'matiere_id', 'annee_scolaire_id', 'chapitre_id', 'titre', 'description', 'periode',
        'fichier_chemin', 'fichier_nom', 'fichier_taille', 'statut', 'publie_le', 'notifie_le', 'masque_le', 'masque_par', 'masque_motif',
    ];

    protected $casts = ['publie_le' => 'datetime', 'notifie_le' => 'datetime', 'masque_le' => 'datetime', 'fichier_taille' => 'integer'];

    protected $hidden = ['fichier_chemin'];

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function chapitre(): BelongsTo
    {
        return $this->belongsTo(Chapitre::class);
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(Classe::class, 'cours_classe', 'cours_id', 'classe_id');
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(CoursConsultation::class);
    }

    public function scopeVisibles(Builder $query): Builder
    {
        return $query->where('cours.statut', 'publie')->whereNull('cours.masque_le')->where('cours.publie_le', '<=', now());
    }

    /** Cours publiés de la classe où l'élève est inscrit pour l'année en cours. */
    public function scopePourEleve(Builder $query, Eleve $eleve): Builder
    {
        $inscriptions = Inscription::query()->actives()->where('eleve_id', $eleve->id)
            ->whereHas('anneeScolaire', fn ($q) => $q->where('active', true))->get(['classe_id', 'annee_scolaire_id']);

        return $query->visibles()
            ->whereIn('cours.annee_scolaire_id', $inscriptions->pluck('annee_scolaire_id'))
            ->whereHas('classes', fn ($q) => $q->whereIn('classes.id', $inscriptions->pluck('classe_id')));
    }

    public function scopeFiltrer(Builder $query, array $f): Builder
    {
        return $query
            ->when($f['matiere'] ?? null, fn ($q, $v) => $q->where('cours.matiere_id', (int) $v))
            ->when($f['chapitre'] ?? null, fn ($q, $v) => $q->where('cours.chapitre_id', (int) $v))
            ->when($f['classe'] ?? null, fn ($q, $v) => $q->whereHas('classes', fn ($q) => $q->where('classes.id', (int) $v)))
            ->when($f['periode'] ?? null, fn ($q, $v) => $q->where('cours.periode', (string) $v))
            ->when(trim((string) ($f['q'] ?? '')), function ($q, $v) {
                $motif = '%' . addcslashes($v, '%_\\') . '%';
                $q->where(fn ($q) => $q->where('cours.titre', 'like', $motif)->orWhere('cours.description', 'like', $motif));
            });
    }

    /** Par matière, puis chapitre dans l'ordre choisi, puis date de dépôt. */
    public function scopeRanges(Builder $query): Builder
    {
        return $query->select('cours.*')
            ->leftJoin('chapitres', 'chapitres.id', '=', 'cours.chapitre_id')
            ->join('matieres', 'matieres.id', '=', 'cours.matiere_id')
            ->orderBy('matieres.nom')->orderByRaw('chapitres.ordre IS NULL')->orderBy('chapitres.ordre')->orderBy('chapitres.id')->orderBy('cours.id');
    }

    public function getEtatAttribute(): string
    {
        return match (true) {
            $this->masque_le !== null => 'masque',
            $this->statut !== 'publie' => 'brouillon',
            $this->publie_le?->isFuture() => 'programme',
            default => 'publie',
        };
    }

    public function getTailleLisibleAttribute(): string
    {
        return $this->fichier_taille >= 1048576
            ? number_format($this->fichier_taille / 1048576, 1, ',', ' ') . ' Mo'
            : max(1, (int) round($this->fichier_taille / 1024)) . ' Ko';
    }

    /** Nom proposé au téléchargement, sans caractère gênant pour un système de fichiers. */
    public function getNomTelechargementAttribute(): string
    {
        $nom = trim(preg_replace('#[\\\\/:*?"<>|%\x00-\x1F]+#u', ' ', pathinfo($this->fichier_nom, PATHINFO_FILENAME)) ?? '');

        return Str::limit($nom !== '' ? $nom : "cours-$this->id", 120, '') . '.pdf';
    }

    /** Un cours d'une année passée ne se modifie plus. */
    public function estModifiable(): bool
    {
        return (bool) $this->anneeScolaire?->active;
    }
}
