<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Chapitre d'un enseignant dans une matière, pour une année.
 *
 * @property int $id
 * @property string $titre
 * @property int $ordre
 */
class Chapitre extends Model
{
    use AppartientAEtablissement;

    protected $fillable = ['enseignant_id', 'matiere_id', 'annee_scolaire_id', 'titre', 'ordre'];

    protected $casts = ['ordre' => 'integer'];

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function cours(): HasMany
    {
        return $this->hasMany(Cours::class);
    }
}
