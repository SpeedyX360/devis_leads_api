<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EnregistrerLeadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // La clé du site est déjà vérifiée par le middleware.
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'provenance' => ['required', 'string', 'max:255', 'url:http,https'],
            'origine' => ['required', 'string', 'in:devis,contact'],
            'nom' => ['required', 'string', 'max:200'],
            'telephone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'string', 'max:254', 'email'],
            'societe' => ['nullable', 'string', 'max:200'],
            'siren' => ['nullable', 'string', 'digits:9'],
            'activite' => ['nullable', 'string', 'max:120'],
            'code_postal' => ['nullable', 'string', 'max:10'],
            // Sans forme fixe : chaque formulaire pose ses propres questions.
            'donnees' => ['required', 'array'],
        ];
    }
}
