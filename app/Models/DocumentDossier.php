<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Dossier de documents, partagé par l'administration de l'école. */
class DocumentDossier extends Model
{
    use AppartientAEtablissement;

    protected $fillable = ['nom'];

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'dossier_id');
    }
}
