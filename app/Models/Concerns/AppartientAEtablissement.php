<?php

namespace App\Models\Concerns;

use App\Models\Etablissement;
use App\Models\User;
use App\Support\Cloisonnement;
use App\Support\EtablissementCourant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Un utilisateur ne lit et n'enregistre que les données de son établissement.
 */
trait AppartientAEtablissement
{
    public static function bootAppartientAEtablissement(): void
    {
        static::addGlobalScope('etablissement', function (Builder $query) {
            $filtre = app(EtablissementCourant::class)->filtre();

            if ($filtre !== null) {
                Cloisonnement::appliquer($query, $query->getModel()->getTable(), $filtre);
            }
        });

        static::creating(function (Model $modele) {
            if (!in_array($modele->getTable(), Cloisonnement::DIRECTES, true)) {
                return;
            }

            $courant = app(EtablissementCourant::class);

            if ($courant->filtre() !== null || !$modele->etablissement_id) {
                $modele->etablissement_id = $courant->pourCreation();
            }

            // Un compte sans établissement ne voit rien : c'est le cas du super administrateur avant son rôle.
            if (!$modele->etablissement_id && !$modele instanceof User) {
                throw new \LogicException('Établissement non précisé pour « ' . $modele->getTable() . ' ».');
            }
        });

        static::saving(function (Model $modele) {
            $filtre = app(EtablissementCourant::class)->filtre();

            if ($filtre === null) {
                return;
            }

            foreach (array_intersect_key($modele->getDirty(), Cloisonnement::REFERENCES) as $colonne => $id) {
                if ($id !== null && !Cloisonnement::contient(Cloisonnement::REFERENCES[$colonne], $id, $filtre)) {
                    throw ValidationException::withMessages([
                        $colonne => "L'élément choisi n'existe pas dans votre établissement.",
                    ]);
                }
            }
        });
    }

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }
}
