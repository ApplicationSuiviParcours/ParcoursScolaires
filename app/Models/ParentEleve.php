<?php

namespace App\Models;


use App\Models\Concerns\AppartientAEtablissement;use App\Support\Avatar;
use App\Support\Matricule;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use App\Models\Eleve;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $matricule
 * @property string $nom
 * @property string $prenom
 * @property string $genre
 * @property string|null $profession
 * @property string|null $telephone
 * @property string|null $email
 * @property string|null $adresse
 * @property string|null $photo
 * @property \Carbon\Carbon|null $date_naissance
 * @property string|null $lieu_naissance
 * @property bool $statut
 * @property string|null $notes
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * 
 * @property-read string $full_name
 * @property-read string $initiales
 * @property-read int $enfants_count
 * @property-read string $nom_complet
 * @property-read string $photo_url
 * @property-read string $genre_text
 * @property-read string $avatar_color
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Eleve[] $enfants_avec_classe
 * 
 * @property-read \App\Models\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Eleve[] $eleves
 * 
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve query()
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve where($column, $operator = null, $value = null, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve whereIn(string $column, $values, string $boolean = 'and', bool $not = false)
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve whereYear(string $column, $value, string $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve orderBy($column, $direction = 'asc')
 * @method static \Illuminate\Pagination\LengthAwarePaginator paginate($perPage = null, $columns = ['*'], $pageName = 'page', $page = null)
 * @method static \App\Models\ParentEleve|null find($id, $columns = ['*'])
 * @method static \App\Models\ParentEleve findOrFail($id, $columns = ['*'])
 * @method static \App\Models\ParentEleve|null first($columns = ['*'])
 * @method static \App\Models\ParentEleve firstOrFail($columns = ['*'])
 * @method static \App\Models\ParentEleve create(array $attributes = [])
 * @method bool delete()
 * @method bool update(array $attributes = [], array $options = [])
 * @method int count()
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve whereNull($column, $boolean = 'and', $not = false)
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve whereNotNull($column, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve has($relation, $operator = '>=', $count = 1, $boolean = 'and', \Closure $callback = null)
 * @method bool exists()
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve actif()
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve inactif()
 * @method static \Illuminate\Database\Eloquent\Builder|ParentEleve search($search)
 * 
 * @mixin \Illuminate\Database\Eloquent\Builder
 * @mixin \Eloquent
 */
class ParentEleve extends Model
{
    use AppartientAEtablissement, HasFactory;

    protected $table = 'parent_eleves';

    protected $fillable = [
        'user_id',
        'matricule',
        'nom',
        'prenom',
        'genre',
        'profession',
        'telephone',
        'email',
        'adresse',
        'photo',
        'date_naissance',
        'lieu_naissance',
        'statut',
        'notes',
    ];

    protected $casts = [
        'date_naissance' => 'date',
        'statut' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Le numéro sert d'identifiant dans l'application des parents
        static::saving(fn (self $parent) => $parent->telephone_normalise = self::normaliserTelephone($parent->telephone));
    }

    /** Seulement les chiffres du numéro, sans le « 00 » international : « +242 06 906 08 93 » → « 242069060893 ». */
    public static function normaliserTelephone(?string $telephone): ?string
    {
        $chiffres = preg_replace('/\D+/', '', (string) $telephone);
        $chiffres = str_starts_with($chiffres, '00') ? substr($chiffres, 2) : $chiffres;

        return $chiffres === '' ? null : $chiffres;
    }

    /**
     * Même numéro, écrit avec ou sans indicatif du pays : l'un finit par l'autre,
     * et la partie commune compte au moins 8 chiffres.
     */
    public static function memeTelephone(?string $a, ?string $b): bool
    {
        if (! $a || ! $b) {
            return false;
        }
        [$court, $long] = strlen($a) <= strlen($b) ? [$a, $b] : [$b, $a];

        return strlen($court) >= 8 && str_ends_with($long, $court);
    }

    protected $appends = [
        'full_name',
        'initiales',
        'enfants_count',
        'nom_complet',
        'photo_url',
    ];

    /**
     * Relation avec l'utilisateur (compte de connexion)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation avec les élèves (enfants)
     */
    public function eleves(): BelongsToMany
    {
        return $this->belongsToMany(Eleve::class, 'eleve_parents', 'parent_eleve_id', 'eleve_id')
                    ->using(EleveParent::class)
                    ->withPivot('lien_parental')
                    ->withTimestamps();
    }

    /**
     * ✅ AJOUT: Vérifier si le parent a un compte utilisateur
     */
    public function hasUserAccount(): bool
    {
        return !is_null($this->user_id);
    }

    /**
     * ✅ AJOUT: Getter pour le nombre d'enfants
     */
    public function getEnfantsCountAttribute(): int
    {
        return $this->relationLoaded('eleves') ? $this->eleves->count() : $this->eleves()->count();
    }

    /**
     * Scope pour les parents actifs
     */
    public function scopeActif($query)
    {
        return $query->whereIn('statut', [1, true]);
    }

    /**
     * Scope pour les parents inactifs
     */
    public function scopeInactif($query)
    {
        return $query->where('statut', false);
    }

    /**
     * Scope pour rechercher un parent
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function($q) use ($search) {
            $q->where('nom', 'like', '%'.$search.'%')
              ->orWhere('prenom', 'like', '%'.$search.'%')
              ->orWhere('email', 'like', '%'.$search.'%')
              ->orWhere('telephone', 'like', '%'.$search.'%')
              ->orWhere('matricule', 'like', '%'.$search.'%');
        });
    }

    /**
     * Obtenir le nom complet
     */
    public function getFullNameAttribute(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }

    /**
     * Obtenir les initiales
     */
    public function getInitialesAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->prenom, 0, 1) . mb_substr($this->nom, 0, 1));
    }

    /**
     * Obtenir le genre en texte
     */
    public function getGenreTextAttribute(): string
    {
        return match($this->genre) {
            'm' => 'Masculin',
            'f' => 'Féminin',
            default => 'Non spécifié',
        };
    }

    /**
     * Obtenir la couleur de fond pour l'avatar
     */
    public function getAvatarColorAttribute(): string
    {
        $colors = [
            'bg-blue-500',
            'bg-green-500',
            'bg-yellow-600',
            'bg-red-500',
            'bg-purple-500',
            'bg-pink-500',
            'bg-indigo-500',
        ];

        return $colors[crc32($this->id ?? $this->nom) % count($colors)];
    }

    /**
     * Obtenir la liste des enfants avec leur classe
     */
    public function getEnfantsAvecClasseAttribute()
    {
        return $this->eleves()->with('inscriptions.classe')->get();
    }

    /**
     * Activer le parent
     */
    public function activer(): bool
    {
        return $this->update(['statut' => true]);
    }

    /**
     * Désactiver le parent
     */
    public function desactiver(): bool
    {
        return $this->update(['statut' => false]);
    }

    /**
     * ✅ NOUVEAU: Génère un matricule unique pour le parent
     * Format: PAR + AAAA + Première lettre du nom + Numéro séquentiel (4 chiffres)
     */
    public static function genererMatricule($nom)
    {
        return Matricule::generer('parent_eleves', 'PAR', $nom);
    }

    /**
     * ✅ NOUVEAU: Boot du modèle pour auto-générer le matricule
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($parent) {
            if (empty($parent->matricule)) {
                $parent->matricule = self::genererMatricule($parent->nom);
            }
            if ($parent->email) {
                $existing = self::withoutGlobalScope('etablissement')->where('email', $parent->email)->exists();
                if ($existing) {
                    throw new \Exception('Un parent avec cet email existe déjà.');
                }
            }
        });

        static::deleting(function ($parent) {
            if ($parent->eleves()->exists()) {
                throw new \Exception('Impossible de supprimer un parent qui a des enfants.');
            }
        });
    }

    /**
     * ✅ AJOUT: Accesseur pour le nom complet
     */
    public function getNomCompletAttribute(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }

    /**
     * ✅ AJOUT: Récupère l'URL complète de la photo
     */
    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo) {
            return asset('storage/' . $this->photo);
        }

        // Avatar par défaut avec les initiales
        return Avatar::url($this->nom_complet);
    }

    /**
     * ✅ NOUVEAU: Accesseur pour le genre (toujours renvoyer en minuscule 'm' ou 'f')
     */
    public function getGenreAttribute($value): string
    {
        return strtolower($value ?? 'm');
    }

    /**
     * ✅ NOUVEAU: Mutateur pour le genre (toujours sauvegarder en minuscule 'm' ou 'f')
     */
    public function setGenreAttribute($value)
    {
        $this->attributes['genre'] = strtolower(substr(trim($value), 0, 1));
    }
}