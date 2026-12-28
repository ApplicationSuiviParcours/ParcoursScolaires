<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Carte scolaire déclarée perdue : elle n'est plus valable au scan. */
class CartePerdue extends Model
{
    use AppartientAEtablissement;

    protected $table = 'cartes_perdues';

    protected $fillable = ['eleve_id', 'annee_scolaire_id', 'numero', 'declaree_par'];

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'declaree_par');
    }
}
