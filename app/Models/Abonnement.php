<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Une période payée par une école. Elle s'annule mais ne se supprime pas.
 *
 * @property int $id
 * @property string $formule_nom
 * @property int|null $max_eleves
 * @property int $montant
 * @property \Illuminate\Support\Carbon $debut
 * @property \Illuminate\Support\Carbon $fin dernier jour inclus
 */
class Abonnement extends Model
{
    use AppartientAEtablissement;

    public const MODES = ['especes' => 'Espèces', 'mobile_money' => 'Mobile Money', 'virement' => 'Virement', 'cheque' => 'Chèque', 'offert' => 'Offert ou essai'];

    protected $fillable = ['etablissement_id', 'formule_id', 'formule_nom', 'max_eleves', 'montant', 'debut', 'fin', 'mode', 'reference', 'enregistre_par', 'annule_le', 'annule_par', 'annule_motif'];

    protected $casts = ['montant' => 'integer', 'max_eleves' => 'integer', 'debut' => 'date', 'fin' => 'date', 'annule_le' => 'datetime'];

    public function scopeValides(Builder $query): Builder
    {
        return $query->whereNull('annule_le');
    }

    /** Prix de la plateforme, dans sa propre monnaie. */
    public static function prix(int $montant): string
    {
        return number_format($montant, 0, ',', "\u{00A0}") . "\u{00A0}" . config('abonnement.monnaie');
    }
}
