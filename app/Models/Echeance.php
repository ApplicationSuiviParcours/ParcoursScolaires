<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tranche d'une grille tarifaire. */
class Echeance extends Model
{
    use AppartientAEtablissement;

    protected $fillable = ['grille_tarifaire_id', 'ordre', 'libelle', 'montant', 'date_limite'];

    protected $casts = ['montant' => 'integer', 'date_limite' => 'date'];

    public function grille(): BelongsTo
    {
        return $this->belongsTo(GrilleTarifaire::class, 'grille_tarifaire_id');
    }
}
