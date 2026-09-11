<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ConsignerResultatCrmRequest extends FormRequest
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
            // « en_cours » est l'état de départ, pas un résultat.
            'statut_crm' => ['required', 'string', 'in:transmis,refuse'],
            'motif_crm' => ['nullable', 'string', 'max:500'],
        ];
    }
}
