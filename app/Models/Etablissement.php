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

    public const TYPES = [
        'primaire' => 'École primaire',
        'college' => 'Collège',
        'lycee' => 'Lycée',
        'complexe' => 'Complexe scolaire',
    ];

    /** Comptes créés par le super administrateur pour faire fonctionner une école. */
    public const ROLES_GESTION = ['administrateur', 'comptable'];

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

    public function enseignants(): HasMany
    {
        return $this->hasMany(Enseignant::class);
    }

    public function parents(): HasMany
    {
        return $this->hasMany(ParentEleve::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }

    public function matieres(): HasMany
    {
        return $this->hasMany(Matiere::class);
    }

    public function anneesScolaires(): HasMany
    {
        return $this->hasMany(AnneeScolaire::class);
    }

    public function gestionnaires(): HasMany
    {
        return $this->users()->whereHas('roles', fn ($q) => $q->whereIn('name', self::ROLES_GESTION));
    }

    /** Une école ne disparaît que si elle n'a encore servi à rien. */
    public function supprimable(): bool
    {
        foreach (['eleves', 'enseignants', 'parents', 'classes'] as $relation) {
            if ($this->$relation()->exists()) {
                return false;
            }
        }

        return true;
    }

    public function getTypeLibelleAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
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
