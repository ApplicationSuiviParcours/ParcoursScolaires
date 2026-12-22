<?php

namespace App\Models;


use App\Models\Concerns\AppartientAEtablissement;use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\AnneeScolaire;
use App\Models\Note;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id
 * @property int $eleve_id
 * @property int $classe_id
 * @property int $annee_scolaire_id
 * @property string $periode
 * @property float|null $moyenne_generale
 * @property float|null $moyenne_classe
 * @property int|null $rang
 * @property int|null $effectif_classe
 * @property string|null $appreciation_generale
 * @property \Carbon\Carbon $date_bulletin
 * 
 * @property-read string $mention
 * @property-read bool $est_admis
 * @property-read string $appreciation
 * @property-read float $ecart_classe
 * @property-read array $moyennes_par_matiere
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Note[] $notes_directes
 * 
 * @property-read \App\Models\Eleve $eleve
 * @property-read \App\Models\Classe $classe
 * @property-read \App\Models\AnneeScolaire $anneeScolaire
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Note[] $notesBulletin
 * 
 * @method static \Illuminate\Database\Eloquent\Builder|Bulletin query()
 * @method static \Illuminate\Database\Eloquent\Builder|Bulletin where($column, $operator = null, $value = null, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|Bulletin whereIn(string $column, $values, string $boolean = 'and', bool $not = false)
 * @method static \Illuminate\Database\Eloquent\Builder|Bulletin orderBy($column, $direction = 'asc')
 * @method static \Illuminate\Database\Eloquent\Builder|Bulletin with($relations)
 * @method static \Illuminate\Database\Eloquent\Collection|static[] get($columns = ['*'])
 * @method static \Illuminate\Pagination\LengthAwarePaginator paginate($perPage = null, $columns = ['*'], $pageName = 'page', $page = null)
 * @method static \App\Models\Bulletin|null find($id, $columns = ['*'])
 * @method static \App\Models\Bulletin findOrFail($id, $columns = ['*'])
 * @method static \App\Models\Bulletin|null first($columns = ['*'])
 * @method static \App\Models\Bulletin firstOrFail($columns = ['*'])
 * @method static \App\Models\Bulletin create(array $attributes = [])
 * @method bool delete()
 * @method bool update(array $attributes = [], array $options = [])
 * @method int count()
 * @method static \Illuminate\Database\Eloquent\Builder|Bulletin whereNull($column, $boolean = 'and', $not = false)
 * @method static \Illuminate\Database\Eloquent\Builder|Bulletin whereNotNull($column, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|Bulletin has($relation, $operator = '>=', $count = 1, $boolean = 'and', \Closure $callback = null)
 * @method bool exists()
 * 
 * @mixin \Illuminate\Database\Eloquent\Builder
 * @mixin \Eloquent
 */
class Bulletin extends Model
{
    use AppartientAEtablissement, HasFactory;

    protected $fillable = [
        'eleve_id',
        'classe_id',
        'annee_scolaire_id',
        'periode',
        'moyenne_generale',
        'moyenne_classe',
        'rang',
        'effectif_classe',
        'appreciation_generale',
        'date_bulletin',
        'status',
    ];

    /**
     * Seuls les administrateurs voient les bulletins non publiés.
     * Le filtre est global pour qu'aucun écran parent ou élève ne puisse l'oublier.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('visibilite', function (Builder $query) {
            $user = Auth::user();

            if ($user instanceof User && !$user->isAdmin()) {
                $query->where($query->qualifyColumn('status'), 'publie');

                // Réglage de l'école : le bulletin attend que les tranches en retard soient réglées
                if (Etablissement::courant()->bloquer_bulletin && $user->hasAnyRole(['parent', 'eleve'])) {
                    $query->whereNotExists(fn ($q) => $q->selectRaw('1')->from('frais_eleves')
                        ->whereColumn('frais_eleves.eleve_id', 'bulletins.eleve_id')
                        ->whereColumn('frais_eleves.annee_scolaire_id', 'bulletins.annee_scolaire_id')
                        ->whereColumn('frais_eleves.montant_paye', '<', 'frais_eleves.montant_net')
                        ->whereDate('frais_eleves.date_limite', '<', today()));
                }
            }
        });
    }

    /** Message à montrer à la famille quand des bulletins sont cachés pour frais en retard (réglage de l'école). */
    public static function messageBlocage(int $eleveId): ?string
    {
        return Etablissement::courant()->bloquer_bulletin && FraisEleve::query()->enRetard()->where('eleve_id', $eleveId)->exists()
            ? "Des frais de scolarité sont en retard : les bulletins de l'année concernée seront visibles une fois la situation réglée."
            : null;
    }

    /**
     * Vérifie si le bulletin est validé
     */
    public function isValidated(): bool
    {
        return $this->status === 'valide' || $this->status === 'publie';
    }

    /**
     * Vérifie si le bulletin est publié
     */
    public function isPublished(): bool
    {
        return $this->status === 'publie';
    }

    protected $casts = [
        'moyenne_generale' => 'float',
        'moyenne_classe' => 'float',
        'rang' => 'integer',
        'effectif_classe' => 'integer',
        'date_bulletin' => 'date',
    ];

    /**
     * Relation avec l'élève
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    /**
     * Relation avec la classe
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    /**
     * Relation avec l'année scolaire
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation avec les notes du bulletin (via clé étrangère bulletin_id dans notes)
     * À utiliser si vous avez ajouté bulletin_id à la table notes
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'bulletin_id');
    }

    /**
     * Relation many-to-many avec les notes via table pivot (RECOMMANDÉ)
     * À utiliser si vous avez créé la table pivot bulletin_note
     */
    public function notesBulletin(): BelongsToMany
{
    return $this->belongsToMany(Note::class, 'bulletin_note')
                ->withPivot('coefficient', 'appreciation') // Retiré 'rang_matiere'
                ->withTimestamps();
}

    /**
     * Calculer la moyenne générale à partir des notes
     */
    public function calculerMoyenneGenerale(): float
    {
        $total = 0;
        $coefficientTotal = 0;
        
        foreach ($this->notesBulletin as $note) {
            $coefficient = $note->pivot->coefficient ?? 1;
            $total += $note->note * $coefficient;
            $coefficientTotal += $coefficient;
        }
        
        return $coefficientTotal > 0 ? round($total / $coefficientTotal, 2) : 0;
    }

    /**
     * Obtenir les moyennes par matière
     */
    public function getMoyennesParMatiereAttribute()
    {
        $moyennes = [];
        
        foreach ($this->notesBulletin->groupBy('evaluation.matiere_id') as $matiereId => $notes) {
            $total = 0;
            $coeffTotal = 0;
            $matiere = $notes->first()->evaluation->matiere;
            
            foreach ($notes as $note) {
                $coeff = $note->pivot->coefficient ?? 1;
                $total += $note->note * $coeff;
                $coeffTotal += $coeff;
            }
            
            $moyennes[$matiereId] = [
                'matiere' => $matiere,
                'moyenne' => $coeffTotal > 0 ? round($total / $coeffTotal, 2) : 0,
                'nombre_notes' => $notes->count(),
                'coefficient_total' => $coeffTotal,
            ];
        }
        
        return $moyennes;
    }

    /**
     * ✅ AJOUT: Récupérer les notes directement sans passer par la table pivot
     * Utile si la migration/synchronisation de la table pivot n'a pas été faite
     */
    public function getNotesDirectesAttribute()
    {
        return Note::query()->where('eleve_id', $this->eleve_id)
            ->whereHas('evaluation', function($q) {
                $q->where('classe_id', $this->classe_id)
                  ->where('annee_scolaire_id', $this->annee_scolaire_id)
                  ->where('periode', $this->periode);
            })
            ->with(['evaluation.matiere'])
            ->get();
    }

    /**
     * Déterminer la mention en fonction de la moyenne
     */
    public function getMentionAttribute(): string
    {
        if ($this->moyenne_generale >= 16) {
            return 'Très bien';
        } elseif ($this->moyenne_generale >= 14) {
            return 'Bien';
        } elseif ($this->moyenne_generale >= 12) {
            return 'Assez bien';
        } elseif ($this->moyenne_generale >= 10) {
            return 'Passable';
        } else {
            return 'Insuffisant';
        }
    }



    /**
     * Vérifier si l'élève est admis
     */
    public function getEstAdmisAttribute(): bool
    {
        return $this->moyenne_generale >= Etablissement::courant()->seuil_sur20;
    }

    /**
     * Accessor pour appreciation (mappe appreciation_generale avec default vide)
     */
    public function getAppreciationAttribute(): string
    {
        return $this->appreciation_generale ?: '';
    }

    /**
     * ✅ AJOUT: Calcul de l'écart avec la moyenne de la classe
     */
    public function getEcartClasseAttribute(): float
    {
        if (!$this->moyenne_classe) return 0;
        return round($this->moyenne_generale - $this->moyenne_classe, 2);
    }


    /**
     * Scope pour filtrer par période
     */
    public function scopeForPeriode($query, $periode)
    {
        return $query->where('periode', $periode);
    }

    /**
     * Scope pour filtrer par année scolaire
     */
    public function scopeForAnneeScolaire($query, $anneeScolaireId)
    {
        return $query->where('annee_scolaire_id', $anneeScolaireId);
    }

    /**
     * Scope pour les bulletins récents
     */
    public function scopeRecents($query, $limit = 5)
    {
        return $query->orderBy('date_bulletin', 'desc')->limit($limit);
    }
}