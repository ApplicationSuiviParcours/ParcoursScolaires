<?php

namespace App\Models;

use App\Support\Cloisonnement;
use App\Support\EtablissementCourant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une ligne du journal : elle se lit, elle ne se modifie ni ne se supprime. */
class JournalAction extends Model
{
    public const ACTIONS = [
        'creation' => 'Création', 'modification' => 'Modification', 'suppression' => 'Suppression', 'annulation' => 'Annulation',
        'role' => 'Rôle', 'compte' => 'Compte', 'mot_de_passe' => 'Mot de passe', 'decision' => 'Décision', 'carte_perdue' => 'Carte perdue',
    ];

    protected $table = 'journal_actions';

    public $timestamps = false;

    protected $casts = ['details' => 'array', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::addGlobalScope('etablissement', function (Builder $query) {
            $filtre = app(EtablissementCourant::class)->filtre();

            if ($filtre !== null) {
                Cloisonnement::appliquer($query, 'journal_actions', $filtre);
            }
        });

        // L'écriture passe par App\Services\Journal.
        static::saving(fn () => throw new \LogicException('Le journal ne se modifie pas.'));
        static::deleting(fn () => throw new \LogicException('Le journal ne se supprime pas.'));
    }

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function getActionLibelleAttribute(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
