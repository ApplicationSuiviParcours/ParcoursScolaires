<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une école. Toutes les données scolaires appartiennent à un seul établissement.
 *
 * @property int $id
 * @property string $nom
 * @property string|null $sigle
 * @property string $prefixe_matricule
 * @property bool $actif
 */
class Etablissement extends Model
{
    use HasFactory;

    public const TYPES = ['primaire', 'college', 'lycee', 'complexe'];

    protected $fillable = [
        'nom', 'sigle', 'type', 'adresse', 'ville', 'telephone', 'email', 'site_web',
        'numero_autorisation', 'prefixe_matricule', 'actif',
    ];

    protected $casts = ['actif' => 'boolean'];

    protected $attributes = ['type' => 'complexe', 'actif' => true];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function eleves(): HasMany
    {
        return $this->hasMany(Eleve::class);
    }

    public function setPrefixeMatriculeAttribute(string $valeur): void
    {
        $this->attributes['prefixe_matricule'] = strtoupper(trim($valeur));
    }

    protected static function booted(): void
    {
        static::deleting(function (Etablissement $etablissement) {
            if ($etablissement->eleves()->withoutGlobalScopes()->exists()) {
                throw new \LogicException('Un établissement qui contient des élèves ne peut pas être supprimé, seulement désactivé.');
            }
        });
    }
}
