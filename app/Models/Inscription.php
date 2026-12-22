<?php

namespace App\Models;


use App\Models\Concerns\AppartientAEtablissement;
use App\Services\FraisService;use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $eleve_id
 * @property int $classe_id
 * @property int $annee_scolaire_id
 * @property \Carbon\Carbon $date_inscription
 * @property string $statut
 * @property string|null $observation
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * 
 * @property-read \App\Models\Eleve $eleve
 * @property-read \App\Models\Classe $classe
 * @property-read \App\Models\AnneeScolaire $anneeScolaire
 * 
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription query()
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription where($column, $operator = null, $value = null, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription whereIn(string $column, $values, string $boolean = 'and', bool $not = false)
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription whereDate(string $column, $value, string $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription whereMonth(string $column, $value, string $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription whereYear(string $column, $value, string $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription orderBy($column, $direction = 'asc')
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription latest($column = null)
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription with($relations)
 * @method static \Illuminate\Pagination\LengthAwarePaginator paginate($perPage = null, $columns = ['*'], $pageName = 'page', $page = null)
 * @method static \App\Models\Inscription|null find($id, $columns = ['*'])
 * @method static \App\Models\Inscription findOrFail($id, $columns = ['*'])
 * @method static \App\Models\Inscription|null first($columns = ['*'])
 * @method static \App\Models\Inscription firstOrFail($columns = ['*'])
 * @method static \App\Models\Inscription create(array $attributes = [])
 * @method bool delete()
 * @method bool update(array $attributes = [], array $options = [])
 * @method int count()
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription whereNull($column, $boolean = 'and', $not = false)
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription whereNotNull($column, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|Inscription has($relation, $operator = '>=', $count = 1, $boolean = 'and', \Closure $callback = null)
 * @method bool exists()
 * @method \App\Models\Inscription|null first($columns = ['*'])
 * 
 * @mixin \Illuminate\Database\Eloquent\Builder
 * @mixin \Eloquent
 */
class Inscription extends Model
{
    use AppartientAEtablissement, HasFactory;

    /** Valeurs de statut considérées comme actives */
    public const STATUTS_ACTIFS = ['inscrit', 'active', '1'];

    /** Décision de fin d'année, validée par l'école. */
    public const DECISIONS = [
        'admis' => 'Admis en classe supérieure',
        'redouble' => 'Redouble',
        'oriente' => 'Orienté',
        'transfere' => 'Transféré',
        'exclu' => 'Exclu',
        'abandon' => 'Abandon',
    ];

    /** Décisions qui ferment la porte d'une réinscription dans l'école. */
    public const DECISIONS_SANS_REINSCRIPTION = ['transfere', 'exclu'];

    protected $fillable = [
        'eleve_id',
        'classe_id',
        'annee_scolaire_id',
        'date_inscription',
        'statut',
        'observation',
        'est_redoublant',
    ];

    // 🔹 Ajout du cast pour que date_inscription soit un objet Carbon
    protected $casts = [
        'date_inscription' => 'datetime',
        'decision_le' => 'datetime',
        'est_redoublant' => 'boolean',
    ];

    public function getDecisionLibelleAttribute(): ?string
    {
        return self::DECISIONS[$this->decision] ?? null;
    }

    public function scopeActives(Builder $query): Builder
    {
        return $query->whereIn('statut', self::STATUTS_ACTIFS);
    }

    public function estActive(): bool
    {
        return in_array((string) ($this->statut ?? 'inscrit'), self::STATUTS_ACTIFS, true);
    }

    /**
     * Refuse une deuxième inscription active pour le même élève la même année.
     */
    private function refuserDoublon(): void
    {
        if (!$this->estActive()) {
            return;
        }

        $existante = static::query()->actives()
            ->where('eleve_id', $this->eleve_id)
            ->where('annee_scolaire_id', $this->annee_scolaire_id)
            ->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))
            ->with('classe')
            ->first();

        if ($existante) {
            throw ValidationException::withMessages([
                'eleve_id' => 'Cet élève a déjà une inscription active cette année, dans la classe '
                    . ($existante->classe?->nom ?? '?') . '. Désactivez-la avant de l\'inscrire ailleurs.',
            ]);
        }
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * ✅ AJOUT: Synchronise la classe_id dans la table eleves 
     * pour assurer la compatibilité et la performance.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function (Inscription $inscription) {
            $inscription->refuserDoublon();

            $etaitActive = $inscription->exists && !$inscription->isDirty('annee_scolaire_id')
                && in_array((string) $inscription->getOriginal('statut'), self::STATUTS_ACTIFS, true);

            if ($inscription->estActive() && !$etaitActive) {
                $ecole = \Illuminate\Support\Facades\DB::table('annee_scolaires')->where('id', $inscription->annee_scolaire_id)->value('etablissement_id');
                app(\App\Services\AbonnementService::class)->verifierPlace((int) $ecole, (int) $inscription->annee_scolaire_id);
            }
        });

        static::saved(function ($inscription) {
            if ($inscription->eleve && $inscription->estActive()) {
                $inscription->eleve->update(['classe_id' => $inscription->classe_id]);
            }
        });

        static::saved(function (Inscription $inscription) {
            if ($inscription->wasRecentlyCreated || $inscription->wasChanged(['classe_id', 'statut', 'annee_scolaire_id'])) {
                app(FraisService::class)->synchroniserInscription($inscription->unsetRelation('classe'));
            }
        });

        static::deleted(function ($inscription) {
            app(FraisService::class)->oublierInscription((int) $inscription->eleve_id, (int) $inscription->annee_scolaire_id);

            $eleve = $inscription->eleve;
            if ($eleve) {
                $latest = $eleve->inscriptions()
                                ->whereIn('statut', ['inscrit', 'active', '1'])
                                ->latest()
                                ->first();
                $eleve->update(['classe_id' => $latest?->classe_id]);
            }
        });
    }
}
