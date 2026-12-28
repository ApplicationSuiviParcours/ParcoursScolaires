<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ancienne version d'un document, gardée à chaque enregistrement. */
class DocumentVersion extends Model
{
    use AppartientAEtablissement;

    public const UPDATED_AT = null;

    protected $fillable = ['document_id', 'version', 'chemin', 'taille', 'modifie_par'];

    protected $casts = ['taille' => 'integer', 'version' => 'integer'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function modifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
}
