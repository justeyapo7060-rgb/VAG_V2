<?php

namespace App\Http\Requests;

use App\Enum\ModePaiement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApprenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // En modification, la route fournit l'apprenant (modèle ou identifiant selon le binding).
        $apprenant = $this->route('apprenant');
        $id = $apprenant instanceof \App\Models\Apprenant ? $apprenant->getKey() : $apprenant;

        return [
            'nom' => ['required', 'string', 'max:100'],
            'prenoms' => ['required', 'string', 'max:150'],
            'telephone' => ['required', 'string', 'max:30'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('apprenants', 'email')->ignore($id, 'id_apprenant'),
            ],

            // Fichiers facultatifs.
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'extrait_naissance' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'carte_identite' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ] + ($this->isMethod('post') ? [
            // À la création : parcours choisis + acompte (1er versement), en FCFA.
            'parcours' => ['required', 'array', 'min:1'],
            'parcours.*' => ['required', 'distinct', 'exists:parcours,id_parcours'],
            'acompte' => ['required', 'integer', 'min:1'],
            'mode_paiement' => ['nullable', Rule::enum(ModePaiement::class)],
        ] : []);
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire.',
            'nom.max' => 'Le nom ne doit pas dépasser 100 caractères.',

            'prenoms.required' => 'Le prénom est obligatoire.',
            'prenoms.max' => 'Le prénom ne doit pas dépasser 150 caractères.',

            'telephone.required' => 'Le numéro de téléphone est obligatoire.',
            'telephone.max' => 'Le numéro de téléphone ne doit pas dépasser 30 caractères.',

            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Veuillez saisir une adresse e-mail valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée par un autre apprenant.',

            'photo.mimes' => 'La photo doit être au format JPG ou PNG.',
            'photo.max' => 'La photo ne doit pas dépasser 2 Mo.',
            'extrait_naissance.mimes' => 'L’extrait de naissance doit être un JPG, un PNG ou un PDF.',
            'extrait_naissance.max' => 'L’extrait de naissance ne doit pas dépasser 5 Mo.',
            'carte_identite.mimes' => 'La carte d’identité doit être au format JPG ou PNG.',
            'carte_identite.max' => 'La carte d’identité ne doit pas dépasser 5 Mo.',

            'parcours.required' => 'Veuillez choisir au moins un parcours.',
            'parcours.array' => 'Le format des parcours sélectionnés est invalide.',
            'parcours.min' => 'Veuillez choisir au moins un parcours.',
            'parcours.*.exists' => 'L\'un des parcours sélectionnés est introuvable.',

            'acompte.required' => 'L’acompte à l’inscription est obligatoire.',
            'acompte.integer' => 'L’acompte doit être un nombre entier (FCFA).',
            'acompte.min' => 'L’acompte doit être supérieur à 0.',
        ];
    }
}
