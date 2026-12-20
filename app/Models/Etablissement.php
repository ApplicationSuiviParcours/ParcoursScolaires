<?php

namespace App\Models;

use App\Support\ImageDocument;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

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

    /** Images reprises sur les documents. */
    public const IMAGES = ['logo', 'cachet', 'signature'];

    protected $fillable = [
        'nom', 'sigle', 'type', 'devise', 'adresse', 'boite_postale', 'ville', 'pays', 'tutelle',
        'telephone', 'email', 'site_web', 'numero_autorisation', 'responsable_nom', 'responsable_titre',
        'prefixe_matricule', 'actif',
    ];

    /** Chemins de fichiers privés : jamais exposés par l'API. */
    protected $hidden = self::IMAGES;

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

    /**
     * École à afficher sur un document : celle de l'élève ou de la classe concernés,
     * sinon celle du compte connecté (listes).
     */
    public static function duDocument(?Model $sujet = null): self
    {
        $id = $sujet?->getAttribute('etablissement_id') ?? auth()->user()?->etablissement_id;

        return ($id ? static::find($id) : null) ?? new static(['nom' => config('app.name')]);
    }

    /** Règles de l'identité, communes au super administrateur et à l'administrateur de l'école. */
    public static function reglesIdentite(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'sigle' => ['nullable', 'string', 'max:30'],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'devise' => ['nullable', 'string', 'max:255'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'boite_postale' => ['nullable', 'string', 'max:50'],
            'ville' => ['nullable', 'string', 'max:255'],
            'pays' => ['nullable', 'string', 'max:255'],
            'tutelle' => ['nullable', 'string', 'max:500'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'site_web' => ['nullable', 'url:http,https', 'max:255'],
            'numero_autorisation' => ['nullable', 'string', 'max:100'],
            'responsable_nom' => ['nullable', 'string', 'max:255'],
            'responsable_titre' => ['nullable', 'string', 'max:100'],
        ];
    }

    public static function messagesIdentite(): array
    {
        return [
            'nom.required' => 'Le nom de l\'établissement est obligatoire.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
            'site_web.url' => 'Le site web doit commencer par http:// ou https://.',
        ];
    }

    /** Image intégrable dans un document, ou null si l'école ne l'a pas fournie. */
    public function image(string $nom): ?string
    {
        return in_array($nom, self::IMAGES, true) ? ImageDocument::enLigne($this->$nom) : null;
    }

    public function getResponsableLibelleAttribute(): string
    {
        return $this->responsable_titre ?: 'La Direction';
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
        static::deleted(fn (Etablissement $etablissement) => Storage::disk(ImageDocument::DISQUE)->deleteDirectory("etablissements/{$etablissement->id}"));

        static::deleting(function (Etablissement $etablissement) {
            if ($etablissement->eleves()->withoutGlobalScopes()->exists()) {
                throw new \LogicException('Un établissement qui contient des élèves ne peut pas être supprimé, seulement désactivé.');
            }
        });
    }
}
