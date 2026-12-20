<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoursConsultation extends Model
{
    use AppartientAEtablissement;

    public const UPDATED_AT = null;

    protected $fillable = ['cours_id', 'user_id', 'type'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
