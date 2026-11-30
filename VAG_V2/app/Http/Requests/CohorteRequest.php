<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Création ou modification d'une cohorte : un parcours et sa période. Aucun minimum d'inscrits à ce stade.
 * En modification, la date de début peut rester inchangée alors qu'elle est passée : CohorteService::update
 * vérifie qu'une date de début modifiée n'est pas dans le passé.
 */
class CohorteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $modification = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'id_parcours' => ['required', 'exists:parcours,id_parcours'],
            'date_debut' => $modification
                ? ['required', 'date']
                : ['required', 'date', 'after_or_equal:today'],
            'date_fin' => $modification
                ? ['required', 'date', 'after:date_debut', 'after_or_equal:today']
                : ['required', 'date', 'after:date_debut'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_parcours.required' => 'Le parcours est obligatoire.',
            'id_parcours.exists' => 'Le parcours sélectionné est introuvable.',
            'date_debut.required' => 'La date de début est obligatoire.',
            'date_debut.date' => 'La date de début n\'est pas valide.',
            'date_debut.after_or_equal' => 'La date de début ne peut pas être dans le passé.',
            'date_fin.required' => 'La date de fin est obligatoire.',
            'date_fin.date' => 'La date de fin n\'est pas valide.',
            'date_fin.after' => 'La date de fin doit être postérieure à la date de début.',
            'date_fin.after_or_equal' => 'La date de fin ne peut pas être dans le passé.',
        ];
    }
}