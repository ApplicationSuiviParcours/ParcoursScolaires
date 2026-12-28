<?php

namespace App\Models;


use App\Models\Concerns\AppartientAEtablissement;use App\Support\Avatar;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany; // ✅ AJOUT
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property bool $is_active
 * @property string|null $photo
 * @property string|null $role
 * @property \Carbon\Carbon|null $email_verified_at
 * @property \Carbon\Carbon|null $last_login_at
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * 
 * @property-read string $role_names
 * @property-read bool $is_admin
 * @property-read bool $is_enseignant
 * @property-read bool $is_eleve
 * @property-read bool $is_parent
 * @property-read string $photo_url
 * @property-read string $initials
 * @property-read string|null $primary_role
 * @property-read string|null $profile_type
 * @property-read mixed $profile
 * @property-read string $formatted_name
 * 
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Notification[] $notifications
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Notification[] $unreadNotifications
 * @property-read \App\Models\Eleve|null $eleve
 * @property-read \App\Models\Enseignant|null $enseignant
 * @property-read \App\Models\ParentEleve|null $parentEleve
 * @property-read \Illuminate\Database\Eloquent\Collection|\Spatie\Permission\Models\Role[] $roles
 * 
 * @method static \Illuminate\Database\Eloquent\Builder|User query()
 * @method static \Illuminate\Database\Eloquent\Builder|User where($column, $operator = null, $value = null, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|User whereDate(string $column, $value, string $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|User whereMonth(string $column, $value, string $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|User whereYear(string $column, $value, string $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|User whereIn(string $column, $values, string $boolean = 'and', bool $not = false)
 * @method static \Illuminate\Database\Eloquent\Builder|User orderBy($column, $direction = 'asc')
 * @method static \Illuminate\Pagination\LengthAwarePaginator paginate($perPage = null, $columns = ['*'], $pageName = 'page', $page = null)
 * @method static \App\Models\User|null find($id, $columns = ['*'])
 * @method static \App\Models\User findOrFail($id, $columns = ['*'])
 * @method static \App\Models\User|null first($columns = ['*'])
 * @method static \App\Models\User firstOrFail($columns = ['*'])
 * @method static \App\Models\User create(array $attributes = [])
 * @method static \Illuminate\Database\Eloquent\Builder|User role($role)
 * @method static \Illuminate\Database\Eloquent\Builder|User active()
 * @method static \Illuminate\Database\Eloquent\Builder|User inactive()
 * @method static \Illuminate\Database\Eloquent\Builder|User search($search)
 * @method bool delete()
 * @method bool update(array $attributes = [], array $options = [])
 * @method int count()
 * @method static \Illuminate\Database\Eloquent\Builder|User whereNull($column, $boolean = 'and', $not = false)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereNotNull($column, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|User has($relation, $operator = '>=', $count = 1, $boolean = 'and', \Closure $callback = null)
 * @method bool exists()
 * 
 * @mixin \Illuminate\Database\Eloquent\Builder
 * @mixin \Eloquent
 */
class User extends Authenticatable
{
    use AppartientAEtablissement, HasApiTokens, HasFactory, Notifiable;
    use HasRoles; // Utilisation du trait Spatie pour les rôles


    /**
     * Les attributs qui sont assignables en masse.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'must_change_password',
        'is_active', // On garde is_active pour le statut du compte
        'photo', // Ajout du champ photo
        'role', // Garder la synchronisation avec la colonne en base de données
        'last_login_at',
        'email_verified_at',
    ];

    /**
     * Les attributs qui doivent être cachés pour la sérialisation.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Les attributs qui doivent être castés.
     *
     * @var array<string, string>
     */
   protected $casts = [
    'email_verified_at' => 'datetime',
    'password' => 'hashed',
    'is_active' => 'boolean',
    'must_change_password' => 'boolean',
    'last_login_at' => 'datetime', // Déjà présent normalement
];

    /**
     * Les attributs qui doivent être ajoutés aux tableaux.
     *
     * @var array
     */
    protected $appends = [
        'role_names',
        'is_admin',
        'is_enseignant',
        'is_eleve',
        'is_parent',
        'photo_url', // Ajout de l'accesseur pour l'URL de la photo
        'initials', // Ajout des initiales pour l'avatar par défaut
    ];



    public const MESSAGE_COMPTE_DESACTIVE = "Votre compte a été désactivé. Contactez l'administration.";

    public const MESSAGE_ETABLISSEMENT_DESACTIVE = "L'accès de votre établissement est suspendu. Contactez la direction.";

    /**
     * Gère la plateforme : aucun établissement, donc aucune donnée filtrée.
     */
    public function estSuperAdmin(): bool
    {
        return $this->etablissement_id === null && $this->hasRole('super_admin');
    }

    /** Rôles qui travaillent sur le site web. L'élève et le parent utilisent l'application mobile. */
    public const ROLES_WEB = ['administrateur', 'comptable', 'enseignant'];

    public function accesWeb(): bool
    {
        return $this->estSuperAdmin() || $this->hasAnyRole(self::ROLES_WEB);
    }

    /** Élève ou parent sans rôle du personnel : son espace est dans l'application mobile. */
    public function reserveAuMobile(): bool
    {
        return !$this->accesWeb() && $this->hasAnyRole(['eleve', 'parent']);
    }

    public function isComptable(): bool
    {
        return $this->hasRole('comptable');
    }

    /** Message à afficher si ce compte ne peut plus utiliser l'application, sinon null. */
    public function motifBlocage(): ?string
    {
        return match (true) {
            $this->is_active === false => self::MESSAGE_COMPTE_DESACTIVE,
            $this->etablissementDesactive() => self::MESSAGE_ETABLISSEMENT_DESACTIVE,
            default => null,
        };
    }

    public function etablissementDesactive(): bool
    {
        return $this->etablissement_id !== null && !$this->etablissement?->actif;
    }

    /**
     * Récupère le libellé du rôle de l'utilisateur
     *
     * @return string
     */
    public function getRoleLibelle(): string
    {
        // Récupère le premier rôle de l'utilisateur
        $role = $this->roles->first();

        if (!$role) {
            return 'Aucun rôle';
        }

        // Vous pouvez personnaliser les libellés ici
        return match($role->name) {
            'administrateur' => 'Administrateur',
            'enseignant' => 'Enseignant',
            'eleve' => 'Élève',
            'parent' => 'Parent',
            'super_admin' => 'Super administrateur',
            'comptable' => 'Comptable',
            default => ucfirst($role->name)
        };
    }

    /**
     * Récupère tous les rôles de l'utilisateur sous forme de libellés
     *
     * @return string
     */
    public function getRolesLibelles(): string
    {
        $roles = $this->roles->map(function($role) {
            return match($role->name) {
                'administrateur' => 'Administrateur',
                'enseignant' => 'Enseignant',
                'eleve' => 'Élève',
                'parent' => 'Parent',
                default => ucfirst($role->name)
            };
        });

        return $roles->implode(', ');
    }




    // MOTS DE PASSE PROVISOIRES

    /**
     * Génère un mot de passe facile à recopier (sans 0/O ni 1/l/I).
     */
    public static function genererMotDePasseProvisoire(int $longueur = 8): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $motDePasse = '';

        for ($i = 0; $i < $longueur; $i++) {
            $motDePasse .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $motDePasse;
    }

    /**
     * Remplace le mot de passe par un provisoire, déconnecte les appareils mobiles
     * et retourne le mot de passe en clair (à transmettre, jamais à stocker).
     */
    public function attribuerMotDePasseProvisoire(): string
    {
        $motDePasse = self::genererMotDePasseProvisoire();

        $this->forceFill([
            'password' => $motDePasse, // haché par le cast
            'must_change_password' => true,
            'remember_token' => null,
        ])->save();

        $this->tokens()->delete();

        return $motDePasse;
    }

    /**
     * Affiche une seule fois les accès à transmettre à l'administrateur, sur la page suivante.
     * L'élève n'a pas de mot de passe (carte scolaire, ou matricule et date de naissance) ;
     * le parent se connecte avec son téléphone, l'enseignant avec son e-mail sur le site.
     */
    public function signalerMotDePasseProvisoire(string $motDePasse, ?string $identifiant = null): void
    {
        [$identifiant, $motDePasse, $note] = match (true) {
            $this->hasRole('eleve') => [$this->eleve?->matricule ?? $identifiant, null,
                "Pas de mot de passe : dans l'application GEST'PARC Élèves, l'élève scanne sa carte scolaire, ou saisit son matricule et sa date de naissance."],
            $this->hasRole('parent') => [$this->parentEleve?->telephone ?: $identifiant, $motDePasse,
                "Numéro de téléphone et mot de passe, dans l'application GEST'PARC Parents. Le mot de passe est à changer à la première connexion."],
            $this->hasRole('enseignant') => [$this->email ?: $identifiant, $motDePasse,
                "Sur le site de l'école, page de connexion des enseignants. Le mot de passe est à changer à la première connexion."],
            default => [$identifiant ?? $this->email, $motDePasse, "Le mot de passe est à changer à la première connexion."],
        };

        $liste = request()->attributes->get('mots_de_passe', []);
        $liste[] = [
            'nom' => $this->name,
            'identifiant' => $identifiant,
            'mot_de_passe' => $motDePasse,
            'note' => $note,
        ];

        request()->attributes->set('mots_de_passe', $liste);
        session()->flash('mots_de_passe', $liste);
    }

    public function matriculeDeConnexion(): ?string
    {
        return $this->eleve?->matricule
            ?? $this->enseignant?->matricule
            ?? $this->parentEleve?->matricule;
    }

    // RELATIONS AJOUTÉES

    /**
     * Relation avec les notifications personnalisées
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Relation avec les notifications non lues
     */
    public function unreadNotifications(): HasMany
    {
        return $this->notifications()->where('read', false);
    }

    /**
     * Relation avec les logs d'activité
     */
    // public function activityLogs(): HasMany
    // {
    //     return $this->hasMany(ActivityLog::class);
    // }

    // ✅ FIN DES RELATIONS AJOUTÉES

    /**
     * Relation avec l'élève associé (si l'utilisateur est un élève)
     */
    public function eleve(): HasOne
    {
        return $this->hasOne(Eleve::class);
    }

    /**
     * Relation avec l'enseignant associé (si l'utilisateur est un enseignant)
     */
    public function enseignant(): HasOne
    {
        return $this->hasOne(Enseignant::class);
    }

    /**
     * Relation avec le parent associé (si l'utilisateur est un parent)
     */
    public function parentEleve(): HasOne
    {
        return $this->hasOne(ParentEleve::class);
    }

    /**
     * Scope pour filtrer les utilisateurs actifs
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope pour filtrer les utilisateurs inactifs
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope pour rechercher des utilisateurs
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%");
        });
    }

    /**
     * Vérifie si l'utilisateur est un administrateur
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('administrateur');
    }

    /**
     * Vérifie si l'utilisateur est un enseignant
     */
    public function isEnseignant(): bool
    {
        return $this->hasRole('enseignant');
    }

    /**
     * Vérifie si l'utilisateur est un élève
     */
    public function isEleve(): bool
    {
        return $this->hasRole('eleve');
    }

    /**
     * Vérifie si l'utilisateur est un parent
     */
    public function isParent(): bool
    {
        return $this->hasRole('parent');
    }

    /**
     * Accesseur pour is_admin
     */
    public function getIsAdminAttribute(): bool
    {
        return $this->isAdmin();
    }

    /**
     * Accesseur pour is_enseignant
     */
    public function getIsEnseignantAttribute(): bool
    {
        return $this->isEnseignant();
    }

    /**
     * Accesseur pour is_eleve
     */
    public function getIsEleveAttribute(): bool
    {
        return $this->isEleve();
    }

    /**
     * Accesseur pour is_parent
     */
    public function getIsParentAttribute(): bool
    {
        return $this->isParent();
    }

    /**
     * Vérifie si l'utilisateur a plusieurs rôles
     */
    public function hasMultipleRoles(): bool
    {
        return $this->roles()->count() > 1;
    }

    /**
     * Obtient le rôle principal de l'utilisateur
     */
    public function getPrimaryRoleAttribute(): ?string
    {
        return $this->roles->first()?->name;
    }

    /**
     * Obtient la liste des noms de rôles
     */
    public function getRoleNamesAttribute(): string
    {
        return $this->roles->pluck('name')->implode(', ');
    }

    /**
     * Obtient le type de profil associé
     */
    public function getProfileTypeAttribute(): ?string
    {
        if ($this->isAdmin()) return 'admin';
        if ($this->isEnseignant()) return 'enseignant';
        if ($this->isEleve()) return 'eleve';
        if ($this->isParent()) return 'parent';
        return null;
    }

    /**
     * Obtient le profil associé
     */
    public function getProfileAttribute()
    {
        return match(true) {
            $this->isAdmin() => null, // Les admins n'ont pas de profil spécifique
            $this->isEnseignant() => $this->enseignant,
            $this->isEleve() => $this->eleve,
            $this->isParent() => $this->parentEleve,
            default => null,
        };
    }

    /**
     * Obtient le nom complet formaté
     */
    public function getFormattedNameAttribute(): string
    {
        return $this->name;
    }

    /**
     * Active le compte utilisateur
     */
    public function activate(): bool
    {
        return $this->update(['is_active' => true]);
    }

    /**
     * Désactive le compte utilisateur
     */
    public function deactivate(): bool
    {
        return $this->update(['is_active' => false]);
    }

    /**
     * Vérifie si le compte peut être activé
     */
    public function canBeActivated(): bool
    {
        return !$this->is_active;
    }

    /**
     * Vérifie si le compte peut être désactivé
     */
    public function canBeDeactivated(): bool
    {
        // Empêcher la désactivation du dernier administrateur
        if ($this->isAdmin() && static::whereHas('roles', fn($q) => $q->where('name', 'administrateur'))->count() === 1) {
            return false;
        }
        return $this->is_active;
    }

    /**
     * Avant boot() : HasRoles y retire les rôles à la suppression, la vérification arriverait trop tard.
     */
    protected static function booting()
    {
        static::deleting(function ($user) {
            // Chaque école garde au moins un administrateur, et la plateforme au moins un super administrateur
            foreach (['administrateur', 'super_admin'] as $role) {
                if ($user->hasRole($role) && static::role($role)->where('etablissement_id', $user->etablissement_id)->count() <= 1) {
                    throw new \Exception('Impossible de supprimer le dernier administrateur.');
                }
            }
        });
    }

    /**
     * Boot du modèle
     */
    protected static function boot()
    {
        parent::boot();

        // Événement avant la suppression
        static::deleting(function ($user) {
            // Supprimer la photo du stockage quand l'utilisateur est supprimé
            if ($user->photo) {
                Storage::disk('public')->delete($user->photo);
            }
        });

        // Événement avant la mise à jour
        static::updating(function ($user) {
            // Si la photo est modifiée, supprimer l'ancienne
            if ($user->isDirty('photo') && $user->getOriginal('photo')) {
                Storage::disk('public')->delete($user->getOriginal('photo'));
            }
        });
    }

    /**
     * Get the photo URL attribute.
     *
     * @return string
     */
    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo) {
            return asset('storage/' . $this->photo);
        }

        // Vérifier si le profil associé a une photo
        $profile = $this->profile;
        if ($profile && isset($profile->photo) && $profile->photo) {
            return asset('storage/' . $profile->photo);
        }

        // Avatar par défaut avec les initiales
        return Avatar::url($this->name);
    }

    /**
     * Get the initials attribute.
     *
     * @return string
     */
    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->name);
        $initials = '';

        foreach ($words as $word) {
            if (!empty($word)) {
                $initials .= mb_strtoupper(mb_substr($word, 0, 1));
            }
        }

        return mb_substr($initials, 0, 2); // Maximum 2 caractères
    }

    /**
     * Vérifie si l'utilisateur a une photo
     *
     * @return bool
     */
    public function hasPhoto(): bool
    {
        return !is_null($this->photo);
    }

    /**
     * Supprime la photo de l'utilisateur
     *
     * @return bool
     */
    public function deletePhoto(): bool
    {
        if ($this->photo) {
            Storage::disk('public')->delete($this->photo);
            return $this->update(['photo' => null]);
        }

        return false;
    }
}
