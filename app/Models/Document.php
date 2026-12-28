<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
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

    protected $fillable = ['titre', 'extension', 'chemin', 'taille', 'version', 'cle', 'cree_par', 'modifie_par'];

    protected $casts = ['taille' => 'integer', 'version' => 'integer'];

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
