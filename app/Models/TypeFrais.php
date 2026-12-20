<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catalogue des frais d'une école. Un frais obligatoire est dû dès l'inscription ;
 * un frais facultatif (cantine, transport) est ajouté élève par élève.
 *
 * @property int $id
 * @property string $nom
 * @property bool $obligatoire
 */
class TypeFrais extends Model
{
    use AppartientAEtablissement;

    protected $table = 'types_frais';

    public const CATEGORIES = [
        'inscription' => 'Inscription', 'scolarite' => 'Scolarité', 'examen' => 'Examen', 'tenue' => 'Tenue',
        'cantine' => 'Cantine', 'transport' => 'Transport', 'assurance' => 'Assurance', 'autre' => 'Autre',
    ];

    protected $fillable = ['nom', 'categorie', 'obligatoire', 'actif'];

    protected $casts = ['obligatoire' => 'boolean', 'actif' => 'boolean'];

    protected $attributes = ['obligatoire' => true, 'actif' => true];

    public function grilles(): HasMany
    {
        return $this->hasMany(GrilleTarifaire::class);
    }

    public function frais(): HasMany
    {
        return $this->hasMany(FraisEleve::class);
    }
}
