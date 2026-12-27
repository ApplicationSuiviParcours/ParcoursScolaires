<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Demande de démonstration envoyée depuis le site de présentation (hors de toute école). */
class DemandeDemo extends Model
{
    protected $table = 'demandes_demo';

    protected $fillable = ['nom', 'fonction', 'ecole', 'pays', 'ville', 'effectif', 'telephone', 'email', 'message'];

    protected $casts = ['traitee_le' => 'datetime'];

    public const EFFECTIFS = [
        'moins-200' => 'Moins de 200 élèves',
        '200-500' => 'De 200 à 500 élèves',
        '500-1000' => 'De 500 à 1 000 élèves',
        'plus-1000' => 'Plus de 1 000 élèves',
    ];

    public function getEffectifLibelleAttribute(): ?string
    {
        return self::EFFECTIFS[$this->effectif] ?? null;
    }
}
