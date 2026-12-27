<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** Demande de démonstration envoyée depuis le site de présentation (hors de toute école). */
class DemandeDemo extends Model
{
    use MassPrunable;

    /** Durée de conservation annoncée dans la politique de confidentialité. */
    public const CONSERVATION_ANS = 3;

    protected $table = 'demandes_demo';

    protected $fillable = ['nom', 'fonction', 'ecole', 'pays', 'ville', 'effectif', 'telephone', 'email', 'message'];

    protected $casts = ['traitee_le' => 'datetime'];

    public const EFFECTIFS = [
        'moins-200' => 'Moins de 200 élèves',
        '200-500' => 'De 200 à 500 élèves',
        '500-1000' => 'De 500 à 1 000 élèves',
        'plus-1000' => 'Plus de 1 000 élèves',
    ];

    /** Supprimées trois ans après le dernier échange (réception, ou traitement s'il est plus récent). */
    public function prunable(): Builder
    {
        $limite = now()->subYears(self::CONSERVATION_ANS);

        return static::where('created_at', '<', $limite)
            ->where(fn ($q) => $q->whereNull('traitee_le')->orWhere('traitee_le', '<', $limite));
    }

    public function getEffectifLibelleAttribute(): ?string
    {
        return self::EFFECTIFS[$this->effectif] ?? null;
    }
}
