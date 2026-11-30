<?php

namespace App\Http\Requests;

use App\Enum\ModePaiement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VersementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'montant' => ['required', 'integer', 'min:1'],
            'mode_paiement' => ['required', Rule::enum(ModePaiement::class)],
            'reference_transaction' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'montant.required' => 'Le montant est obligatoire.',
            'montant.integer' => 'Le montant doit être un nombre entier (FCFA).',
            'montant.min' => 'Le montant doit être supérieur à 0.',
        ];
    }
}
