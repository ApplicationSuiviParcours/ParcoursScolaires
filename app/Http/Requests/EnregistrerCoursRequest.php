<?php

namespace App\Http\Requests;

use App\Models\Etablissement;
use App\Services\CoursService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dépôt ou modification d'un cours, sur le site et par l'API. */
class EnregistrerCoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isEnseignant();
    }

    public function rules(): array
    {
        return [
            'matiere_id' => ['required', 'integer', 'exists:matieres,id'],
            'classes' => ['required', 'array', 'min:1', 'max:50'],
            'classes.*' => ['integer', 'exists:classes,id'],
            'titre' => ['required', 'string', 'max:150'],
            'chapitre' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'periode' => ['nullable', Rule::in(Etablissement::courant()->periodes())],
            'action' => ['required', 'in:brouillon,publier,programmer'],
            'publie_le' => ['required_if:action,programmer', 'nullable', 'date', 'after:now'],
            'fichier' => [$this->route('cours') ? 'nullable' : 'required', 'file', 'extensions:pdf', 'mimetypes:application/pdf', 'max:' . intdiv(CoursService::tailleMax(), 1024)],
        ];
    }

    public function messages(): array
    {
        $taille = CoursService::tailleMaxLisible();

        return [
            'matiere_id.required' => 'Choisissez la matière.',
            'classes.required' => 'Choisissez au moins une classe.',
            'titre.required' => 'Donnez un titre au cours.',
            'publie_le.required_if' => 'Indiquez la date de publication.',
            'publie_le.after' => 'La date de publication doit être dans le futur.',
            'fichier.required' => 'Joignez le fichier PDF du cours.',
            'fichier.uploaded' => "Le fichier n'a pas pu être envoyé : il dépasse sans doute $taille.",
            'fichier.extensions' => 'Seuls les fichiers PDF sont acceptés.',
            'fichier.mimetypes' => 'Ce fichier n\'est pas un vrai PDF. Exportez votre document au format PDF, puis réessayez.',
            'fichier.max' => "Le fichier ne doit pas dépasser $taille.",
        ];
    }
}
