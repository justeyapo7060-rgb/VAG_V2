<?php

namespace App\Http\Requests;

use App\Enum\ModePaiement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Ajout de parcours pour un apprenant existant : sur son inscription active si elle existe,
 * sinon ouverture d'une nouvelle inscription (acompte obligatoire, vérifié par le service).
 */
class InscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parcours' => ['required', 'array', 'min:1'],
            'parcours.*' => ['required', 'distinct', 'exists:parcours,id_parcours'],
            'acompte' => ['nullable', 'integer', 'min:1'],
            'mode_paiement' => ['nullable', Rule::enum(ModePaiement::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'parcours.required' => 'Veuillez choisir au moins un parcours.',
            'parcours.min' => 'Veuillez choisir au moins un parcours.',
            'parcours.*.exists' => 'L\'un des parcours sélectionnés est introuvable.',
            'acompte.integer' => 'L’acompte doit être un nombre entier (FCFA).',
            'acompte.min' => 'L’acompte doit être supérieur à 0.',
        ];
    }
}
