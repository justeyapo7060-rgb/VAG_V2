<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ParcoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_module' => ['required', 'exists:modules,id_module'],
            'intitule' => ['required', 'string', 'max:255'],
            'duree_mois' => ['required', 'integer', 'min:1', 'max:120'],
            'prix' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_module.required' => 'Choisis le module auquel appartient ce parcours.',
            'id_module.exists' => 'Le module sélectionné est introuvable.',
            'intitule.required' => 'L\'intitulé du parcours est obligatoire.',
            'intitule.max' => 'L\'intitulé ne doit pas dépasser 255 caractères.',
            'duree_mois.required' => 'La durée (en mois) est obligatoire.',
            'duree_mois.integer' => 'La durée doit être un nombre entier de mois.',
            'duree_mois.min' => 'La durée doit être d\'au moins 1 mois.',
            'duree_mois.max' => 'La durée ne peut pas dépasser 120 mois.',
            'prix.required' => 'Le prix est obligatoire.',
            'prix.integer' => 'Le prix doit être un nombre entier (FCFA).',
            'prix.min' => 'Le prix doit être supérieur à 0.',
        ];
    }
}
