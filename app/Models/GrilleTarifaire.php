<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Montant d'un frais pour une année : pour une classe, un niveau ou toute l'école.
 *
 * @property int $id
 * @property int $annee_scolaire_id
 * @property int $type_frais_id
 * @property string|null $niveau
 * @property int|null $classe_id
 * @property int $montant
 */
class GrilleTarifaire extends Model
{
    use AppartientAEtablissement;

    protected $table = 'grilles_tarifaires';

    protected $fillable = ['annee_scolaire_id', 'type_frais_id', 'niveau', 'classe_id', 'montant'];

    protected $casts = ['montant' => 'integer'];

    public function typeFrais(): BelongsTo
    {
        return $this->belongsTo(TypeFrais::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function echeances(): HasMany
    {
        return $this->hasMany(Echeance::class)->orderBy('ordre');
    }

    public function getPorteeAttribute(): string
    {
        return match (true) {
            $this->classe_id !== null => 'Classe ' . ($this->classe?->nom ?? '?'),
            $this->niveau !== null => "Niveau $this->niveau",
            default => 'Toutes les classes',
        };
    }

    /** Le tarif le plus précis l'emporte : classe, puis niveau, puis toute l'école. 0 = ne s'applique pas. */
    public function precisionPour(Classe $classe): int
    {
        return match (true) {
            $this->classe_id !== null => (int) $this->classe_id === (int) $classe->id ? 3 : 0,
            $this->niveau !== null => $this->niveau === $classe->niveau ? 2 : 0,
            default => 1,
        };
    }
}
