<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', 'in:eleve,parent'],
            'carte' => ['sometimes', 'nullable', 'string', 'max:500'],
            // Élève sans sa carte
            'matricule' => ['exclude_unless:role,eleve', 'exclude_with:carte', 'required_without:credential', 'nullable', 'string', 'max:50'],
            'credential' => ['nullable', 'string', 'max:50'],
            'date_naissance' => ['exclude_unless:role,eleve', 'exclude_with:carte', 'required', 'date_format:Y-m-d'],
            // Parent
            'telephone' => ['exclude_unless:role,parent', 'exclude_with:carte', 'required_without:credential', 'nullable', 'string', 'max:30'],
            'password' => ['exclude_unless:role,parent', 'exclude_with:carte', 'required', 'string'],
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'role.required' => "Mettez à jour l'application.",
            'role.in' => "Ce compte s'utilise sur le site web de l'école, pas dans l'application.",
            'matricule.required_without' => 'Indiquez votre matricule.',
            'date_naissance.required' => 'Indiquez votre date de naissance.',
            'date_naissance.date_format' => 'Date de naissance invalide.',
            'telephone.required_without' => 'Indiquez votre numéro de téléphone.',
            'password.required' => 'Indiquez votre mot de passe.',
        ];
    }
}
