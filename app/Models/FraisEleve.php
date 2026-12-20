<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une somme due par un élève, en général une tranche.
 * montant_net et montant_paye sont tenus à jour par FraisService.
 *
 * @property int $id
 * @property int $eleve_id
 * @property int $annee_scolaire_id
 * @property int $montant
 * @property int $reduction
 * @property int $montant_net
 * @property int $montant_paye
 * @property \Illuminate\Support\Carbon $date_limite
 * @property-read int $reste
 */
class FraisEleve extends Model
{
    use AppartientAEtablissement;

    protected $table = 'frais_eleves';

    protected $fillable = [
        'eleve_id', 'annee_scolaire_id', 'type_frais_id', 'echeance_id', 'ponctuel', 'libelle',
        'montant', 'reduction', 'motif_reduction', 'reduction_par', 'montant_net', 'montant_paye', 'date_limite', 'relance_le',
    ];

    protected $casts = [
        'montant' => 'integer', 'reduction' => 'integer', 'montant_net' => 'integer', 'montant_paye' => 'integer', 'date_limite' => 'date', 'relance_le' => 'date', 'ponctuel' => 'boolean',
    ];

    protected $attributes = ['reduction' => 0, 'montant_paye' => 0, 'ponctuel' => false];

    protected static function booted(): void
    {
        static::saving(function (FraisEleve $frais) {
            $frais->montant_net = max(0, $frais->montant - $frais->reduction);
        });
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function typeFrais(): BelongsTo
    {
        return $this->belongsTo(TypeFrais::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(PaiementAffectation::class);
    }

    public function scopeNonSoldes(Builder $query): Builder
    {
        return $query->whereColumn('frais_eleves.montant_paye', '<', 'frais_eleves.montant_net');
    }

    public function scopeEnRetard(Builder $query): Builder
    {
        return $query->whereColumn('frais_eleves.montant_paye', '<', 'frais_eleves.montant_net')
            ->whereDate('frais_eleves.date_limite', '<', today());
    }

    public function getResteAttribute(): int
    {
        return max(0, $this->montant_net - $this->montant_paye);
    }

    public function getJoursDeRetardAttribute(): int
    {
        return $this->reste > 0 && $this->date_limite->lt(today()) ? (int) $this->date_limite->diffInDays(today()) : 0;
    }

    public function getStatutAttribute(): string
    {
        return match (true) {
            $this->montant_net === 0 => 'exonere',
            $this->reste === 0 => 'paye',
            $this->jours_de_retard > 0 => 'retard',
            $this->montant_paye > 0 => 'partiel',
            default => 'a_payer',
        };
    }

    public const STATUTS = [
        'exonere' => 'Exonéré', 'paye' => 'Payé', 'retard' => 'En retard', 'partiel' => 'Partiellement payé', 'a_payer' => 'À payer',
    ];
}
