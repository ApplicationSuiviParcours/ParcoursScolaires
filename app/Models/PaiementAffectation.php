<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Part d'un versement qui règle une tranche. */
class PaiementAffectation extends Model
{
    use AppartientAEtablissement;

    protected $fillable = ['paiement_id', 'frais_eleve_id', 'montant'];

    protected $casts = ['montant' => 'integer'];

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class);
    }

    public function frais(): BelongsTo
    {
        return $this->belongsTo(FraisEleve::class, 'frais_eleve_id');
    }
}
