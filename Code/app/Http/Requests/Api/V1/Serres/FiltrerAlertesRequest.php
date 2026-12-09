<?php

namespace App\Http\Requests\Api\V1\Serres;

use App\Enums\TypeAlerte;
use App\Models\Alerte;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtres de GET /alertes : etat (ouvertes ou fermees), serre_id, type,
 * du et au (sur le début de l'alerte), par_page (1 à 200, par défaut 50).
 */
class FiltrerAlertesRequest extends FormRequest
{
    public const PAR_PAGE_DEFAUT = 50;

    public const PAR_PAGE_MAX = 200;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('viewAny', Alerte::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'etat' => ['nullable', 'in:ouvertes,fermees'],
            'serre_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', Rule::enum(TypeAlerte::class)],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
            'par_page' => ['nullable', 'integer', 'min:1', 'max:'.self::PAR_PAGE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'etat.in' => "L'état doit être « ouvertes » ou « fermees ».",
            'type.enum' => 'Le type doit être « seuil » ou « capteur_muet ».',
            'du.date' => 'La date de début est invalide.',
            'au.date' => 'La date de fin est invalide.',
            'au.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
            'par_page.max' => 'Au plus '.self::PAR_PAGE_MAX.' alertes par page.',
        ];
    }
}
