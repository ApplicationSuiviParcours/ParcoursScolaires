<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        // Safely load relations-based counts
        $notesLoaded = $this->relationLoaded('notes');
        $notesCollection = $notesLoaded ? $this->notes : collect([]);

        return [
            'id'              => $this->id,
            'nom'             => $this->nom,
            'type'            => $this->type,
            'type_libelle'    => $this->type_libelle,
            'bareme'          => (float) ($this->bareme ?: 20),
            'date_evaluation' => $this->date_evaluation?->format('Y-m-d'),
            'periode'         => $this->periode,
            'coefficient'     => $this->coefficient,
            'description'     => $this->description,
            'classe'          => new ClasseResource($this->whenLoaded('classe')),
            'matiere'         => new MatiereResource($this->whenLoaded('matiere')),
            'enseignant'      => $this->when($this->relationLoaded('enseignant'), function() {
                return [
                    'id' => $this->enseignant->id,
                    'nom_complet' => $this->enseignant->nom_complet,
                ];
            }),
            'notes_count'     => $notesLoaded ? $notesCollection->count() : (int) $this->notes_count,
            'notes_avg'       => $notesLoaded ? round($this->notesSur20()->avg() ?? 0, 2) : null,
            'notes'           => $this->when($notesLoaded, fn() => NoteResource::collection($notesCollection)),
            'created_at'      => $this->created_at,
            'updated_at'      => $this->updated_at,
        ];
    }
}