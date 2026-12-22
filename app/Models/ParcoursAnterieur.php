<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une année faite dans un autre établissement, avant l'arrivée de l'élève. */
class ParcoursAnterieur extends Model
{
    use AppartientAEtablissement;

    protected $table = 'parcours_anterieurs';

    protected $fillable = ['eleve_id', 'annee', 'ecole', 'ville', 'classe', 'moyenne', 'decision', 'observation'];

    protected $casts = ['moyenne' => 'float'];

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }
}
