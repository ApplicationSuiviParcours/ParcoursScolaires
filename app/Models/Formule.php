<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Offre proposée aux écoles par la plateforme.
 *
 * @property int $id
 * @property string $nom
 * @property int $prix
 * @property int $duree_mois
 * @property int|null $max_eleves
 */
class Formule extends Model
{
    protected $fillable = ['nom', 'prix', 'duree_mois', 'max_eleves', 'actif'];

    protected $casts = ['prix' => 'integer', 'duree_mois' => 'integer', 'max_eleves' => 'integer', 'actif' => 'boolean'];
}
