<?php

namespace App\Http\Requests\Api\V1\Serres;

use App\Models\Mesure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtres de GET /serres/{serre}/mesures : du, au (dates ISO 8601), boitier_id,
 * ordre (asc ou desc, par défaut desc), par_page (1 à 500, par défaut 100).
 */
class FiltrerMesuresRequest extends FormRequest
{
    public const PAR_PAGE_DEFAUT = 100;

    public const PAR_PAGE_MAX = 500;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('viewAny', Mesure::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
            'boitier_id' => ['nullable', 'integer', 'min:1'],
            'ordre' => ['nullable', 'in:asc,desc'],
            'par_page' => ['nullable', 'integer', 'min:1', 'max:'.self::PAR_PAGE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'du.date' => 'La date de début est invalide.',
            'au.date' => 'La date de fin est invalide.',
            'au.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
            'boitier_id.integer' => 'Le boîtier doit être un identifiant numérique.',
            'ordre.in' => "L'ordre doit être « asc » ou « desc ».",
            'par_page.max' => 'Au plus '.self::PAR_PAGE_MAX.' mesures par page.',
        ];
    }
}
