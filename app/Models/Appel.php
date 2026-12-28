<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un appel fait pour une classe, une matière et un créneau, avec le nombre d'absents. */
class Appel extends Model
{
    use AppartientAEtablissement;

    protected $fillable = ['annee_scolaire_id', 'classe_id', 'matiere_id', 'enseignant_id', 'date', 'heure_debut', 'heure_fin', 'absents', 'fait_par'];

    protected $casts = ['date' => 'date', 'absents' => 'integer'];

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fait_par');
    }

    /** « 08:00 » à partir de « 08:00:00 ». */
    public function heure(string $champ): string
    {
        return substr((string) $this->getAttribute($champ), 0, 5);
    }
}
