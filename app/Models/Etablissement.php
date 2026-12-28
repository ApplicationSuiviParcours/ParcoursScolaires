<?php

namespace App\Models;

use App\Support\EtablissementCourant;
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
        'nom', 'sigle', 'couleur', 'type', 'devise', 'adresse', 'boite_postale', 'ville', 'pays', 'tutelle',
        'telephone', 'email', 'site_web', 'numero_autorisation', 'responsable_nom', 'responsable_titre',
        'prefixe_matricule', 'actif', 'systeme_periodes', 'note_max', 'seuil_passage', 'monnaie',
        'relance_jours', 'bloquer_bulletin', 'bloquer_reinscription', 'cours_notifier_parents',
        'carte_modele', 'carte_couleur', 'carte_couleur2',
    ];

    /** Chemins de fichiers privés : jamais exposés par l'API. */
    protected $hidden = self::IMAGES;

    protected $casts = ['actif' => 'boolean', 'note_max' => 'integer', 'seuil_passage' => 'float', 'relance_jours' => 'integer',
        'bloquer_bulletin' => 'boolean', 'bloquer_reinscription' => 'boolean', 'cours_notifier_parents' => 'boolean'];

    protected $attributes = [
        'type' => 'complexe', 'actif' => true,
        'systeme_periodes' => 'trimestre', 'note_max' => 20, 'seuil_passage' => 10, 'monnaie' => 'FCFA',
    ];

    public const PERIODES = [
        'trimestre' => ['Trimestre 1', 'Trimestre 2', 'Trimestre 3'],
        'semestre' => ['Semestre 1', 'Semestre 2'],
    ];

    public const NOTES_MAX = [10, 20, 100];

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
        foreach (['eleves', 'enseignants', 'parents', 'classes', 'abonnements'] as $relation) {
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

    /** École de la requête en cours, ou réglages par défaut s'il n'y en a pas (super administrateur, visiteur). */
    public static function courant(): self
    {
        return app(EtablissementCourant::class)->etablissement();
    }

    /** @return list<string> */
    public function periodes(): array
    {
        return self::PERIODES[$this->systeme_periodes] ?? self::PERIODES['trimestre'];
    }

    /** Période en cours d'après le calendrier scolaire (rentrée en septembre ou octobre). */
    public function periodeActuelle(): string
    {
        $mois = now()->month;

        if ($this->systeme_periodes === 'semestre') {
            return $mois >= 9 || $mois <= 1 ? 'Semestre 1' : 'Semestre 2';
        }

        return match (true) {
            $mois >= 9 => 'Trimestre 1',
            $mois <= 3 => 'Trimestre 2',
            default => 'Trimestre 3',
        };
    }

    /**
     * Les moyennes sont calculées et stockées sur 20 ; elles sont affichées
     * sur la note maximale de l'école.
     */
    public function note(float|int|string|null $sur20): string
    {
        return number_format((float) $sur20 * $this->note_max / 20, 2, ',', '');
    }

    public function noteAvecMax(float|int|string|null $sur20): string
    {
        return "{$this->note($sur20)}/{$this->note_max}";
    }

    public function abonnements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Abonnement::class);
    }

    /** Montant avec séparateur de milliers : 150 000 FCFA. */
    public function montant(int|string|null $montant): string
    {
        return number_format((int) $montant, 0, ',', "\u{00A0}") . "\u{00A0}" . $this->monnaie;
    }

    /** Moyenne de passage ramenée sur 20, pour la comparer aux moyennes stockées. */
    public function getSeuilSur20Attribute(): float
    {
        return $this->note_max > 0 ? $this->seuil_passage * 20 / $this->note_max : 10.0;
    }

    /**
     * Le découpage de l'année ne change pas en cours de route : les évaluations
     * déjà saisies n'apparaîtraient plus dans aucune période.
     */
    public function periodesModifiables(): bool
    {
        $annees = $this->anneesScolaires()->where('active', true)->pluck('id');

        return !Evaluation::withoutGlobalScopes()->whereIn('annee_scolaire_id', $annees)->exists()
            && !Bulletin::withoutGlobalScopes()->whereIn('annee_scolaire_id', $annees)->exists();
    }

    /** Règles de l'identité, communes au super administrateur et à l'administrateur de l'école. */
    public static function reglesIdentite(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'sigle' => ['nullable', 'string', 'max:30'],
            'couleur' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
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

    public static function reglePrefixe(?self $etablissement = null): array
    {
        return ['prefixe_matricule' => ['required', 'regex:/^[A-Z0-9]{2,10}$/', Rule::unique('etablissements', 'prefixe_matricule')->ignore($etablissement?->id)]];
    }

    public static function messagesPrefixe(): array
    {
        return [
            'prefixe_matricule.required' => 'Le préfixe des matricules est obligatoire.',
            'prefixe_matricule.regex' => 'Le préfixe doit contenir de 2 à 10 lettres ou chiffres, sans accent ni espace.',
            'prefixe_matricule.unique' => 'Ce préfixe est déjà utilisé par un autre établissement.',
        ];
    }

    public static function messagesIdentite(): array
    {
        return [
            'nom.required' => 'Le nom de l\'établissement est obligatoire.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
            'site_web.url' => 'Le site web doit commencer par http:// ou https://.',
            'couleur.regex' => 'La couleur doit être au format #RRGGBB, par exemple #1e40af.',
        ];
    }

    /** Couleur principale de l'interface : celle de l'école, ou celle de GEST'PARC. */
    public function couleurPrincipale(): string
    {
        return \App\Support\Palette::valide($this->couleur) ? strtolower($this->couleur) : \App\Support\Palette::DEFAUT;
    }

    /** Modèle de carte scolaire choisi (classique par défaut). */
    public function carteModele(): string
    {
        return array_key_exists((string) $this->carte_modele, \App\Support\FondCarte::MODELES) ? $this->carte_modele : 'classique';
    }

    /** Couleurs de la carte : la principale (celle de l'école par défaut) et l'accent. */
    public function carteCouleurs(): array
    {
        $c1 = \App\Support\Palette::valide($this->carte_couleur) ? strtolower($this->carte_couleur) : strtolower($this->couleurPrincipale());
        $c2 = \App\Support\Palette::valide($this->carte_couleur2) ? strtolower($this->carte_couleur2) : \App\Support\FondCarte::accentPar($c1);

        return [$c1, $c2];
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
        static::saved(fn () => app(EtablissementCourant::class)->oublier());

        static::deleted(fn (Etablissement $etablissement) => Storage::disk(ImageDocument::DISQUE)->deleteDirectory("etablissements/{$etablissement->id}"));

        static::deleting(function (Etablissement $etablissement) {
            if ($etablissement->eleves()->withoutGlobalScopes()->exists()) {
                throw new \LogicException('Un établissement qui contient des élèves ne peut pas être supprimé, seulement désactivé.');
            }
        });
    }
}
