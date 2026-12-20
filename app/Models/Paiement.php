<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un versement. Il n'est jamais supprimé ni réécrit, seulement annulé.
 *
 * @property int $id
 * @property string $numero
 * @property int $montant
 * @property string $statut
 * @property array|null $detail
 * @property int $reste_apres
 */
class Paiement extends Model
{
    use AppartientAEtablissement;

    public const MODES = ['especes' => 'Espèces', 'mobile_money' => 'Mobile Money', 'virement' => 'Virement', 'cheque' => 'Chèque'];

    /** Modes pour lesquels la référence de la transaction est exigée. */
    public const MODES_AVEC_REFERENCE = ['mobile_money', 'virement', 'cheque'];

    private const MODIFIABLES = ['statut', 'annule_par', 'annule_le', 'motif_annulation', 'updated_at', 'detail', 'reste_apres', 'user_id'];

    protected $fillable = [
        'eleve_id', 'annee_scolaire_id', 'exercice', 'sequence', 'numero', 'montant', 'date_paiement', 'mode', 'reference',
        'payeur', 'observation', 'detail', 'reste_apres', 'user_id', 'caissier', 'cle_saisie', 'statut', 'annule_par', 'annule_le', 'motif_annulation',
    ];

    protected $casts = [
        'montant' => 'integer', 'reste_apres' => 'integer', 'sequence' => 'integer', 'exercice' => 'integer',
        'date_paiement' => 'date', 'annule_le' => 'datetime', 'detail' => 'array',
    ];

    protected $attributes = ['statut' => 'valide'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new \LogicException('Un paiement ne se supprime pas : il doit être annulé.'));

        static::updating(function (Paiement $paiement) {
            $interdits = array_diff(array_keys($paiement->getDirty()), self::MODIFIABLES);

            if ($interdits) {
                throw new \LogicException('Un paiement enregistré ne se modifie pas (' . implode(', ', $interdits) . ').');
            }
        });
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(PaiementAffectation::class);
    }

    public function scopeValides(Builder $query): Builder
    {
        return $query->where('paiements.statut', 'valide');
    }

    public function estAnnule(): bool
    {
        return $this->statut === 'annule';
    }

    public function getModeLibelleAttribute(): string
    {
        return self::MODES[$this->mode] ?? $this->mode;
    }
}
