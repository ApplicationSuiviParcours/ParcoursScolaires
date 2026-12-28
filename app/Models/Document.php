<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Document Word, Excel ou PowerPoint de l'école, modifiable avec OnlyOffice. */
class Document extends Model
{
    use AppartientAEtablissement;

    /** Extensions acceptées => [nom affiché, type d'éditeur OnlyOffice]. */
    public const TYPES = [
        'docx' => ['Word', 'word'],
        'xlsx' => ['Excel', 'cell'],
        'pptx' => ['PowerPoint', 'slide'],
    ];

    protected $fillable = ['titre', 'extension', 'chemin', 'taille', 'version', 'cle', 'cree_par', 'modifie_par', 'dossier_id', 'prive'];

    protected $casts = ['taille' => 'integer', 'version' => 'integer', 'prive' => 'boolean', 'cree_par' => 'integer', 'dossier_id' => 'integer'];

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(DocumentDossier::class, 'dossier_id');
    }

    /**
     * Documents que ce compte peut voir : ceux partagés avec l'équipe, et ses documents privés.
     * Un document privé dont l'auteur n'a plus de compte revient à l'administrateur.
     */
    public function scopeVisiblesPour(Builder $query, User $utilisateur): Builder
    {
        return $query->where(fn ($q) => $q->where('prive', false)
            ->orWhere('cree_par', $utilisateur->id)
            ->when($utilisateur->isAdmin(), fn ($q) => $q->orWhereNull('cree_par')));
    }

    public function visiblePour(User $utilisateur): bool
    {
        return !$this->prive || $this->cree_par === $utilisateur->id || ($this->cree_par === null && $utilisateur->isAdmin());
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function modifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }

    public function nomType(): string
    {
        return self::TYPES[$this->extension][0] ?? strtoupper($this->extension);
    }

    public function typeEditeur(): string
    {
        return self::TYPES[$this->extension][1] ?? 'word';
    }

    /** Nom du fichier téléchargé, par exemple « Budget 2026.xlsx ». */
    public function nomFichier(?int $version = null): string
    {
        $nom = trim(preg_replace('/[\\\\\/:*?"<>|]+/', ' ', $this->titre)) ?: 'document';

        return $nom . ($version ? " (version $version)" : '') . '.' . $this->extension;
    }
}
