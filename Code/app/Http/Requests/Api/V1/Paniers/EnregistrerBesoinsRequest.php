<?php

namespace App\Http\Requests\Api\V1\Paniers;

use App\Api\Paniers\EtatPeriode;
use App\Models\Periode;
use App\Support\StructureCourante;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /periodes/{periode}/besoins
 * Corps : { "besoins": [ {"type_panier_id": 1, "nombre_paniers": 25}, ... ] }
 * 0 ou null supprime le besoin de ce type.
 *
 * Règles et messages recopiés de PagePeriode::rules() (nombrePaniers.*), sauf
 * le maximum : 2 147 483 647, la plus grande valeur d'une colonne integer de
 * PostgreSQL (le site annonce 4 294 967 295, que la base refuserait).
 * Période validée : 409.
 */
class EnregistrerBesoinsRequest extends FormRequest
{
    public const NOMBRE_MAX = 2_147_483_647;

    public function authorize(): bool
    {
        $periode = $this->route('periode');

        if (! $periode instanceof Periode || ! $this->user()?->can('update', $periode)) {
            return false;
        }

        EtatPeriode::refuserSiValidee($periode);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'besoins' => ['present', 'array', 'list'],
            'besoins.*' => ['array:type_panier_id,nombre_paniers'],
            'besoins.*.type_panier_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('types_paniers', 'id')->where('structure_id', app(StructureCourante::class)->id()),
            ],
            'besoins.*.nombre_paniers' => ['nullable', 'integer', 'min:0', 'max:'.self::NOMBRE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'besoins.present' => 'La liste « besoins » est obligatoire (elle peut être vide).',
            'besoins.array' => 'Les besoins doivent être une liste de lignes {type_panier_id, nombre_paniers}.',
            'besoins.list' => 'Les besoins doivent être une liste de lignes {type_panier_id, nombre_paniers}.',
            'besoins.*.array' => 'Chaque besoin doit être un objet {type_panier_id, nombre_paniers}.',
            'besoins.*.type_panier_id.required' => 'Le type de panier est obligatoire.',
            'besoins.*.type_panier_id.distinct' => 'Ce type de panier apparaît deux fois.',
            'besoins.*.type_panier_id.exists' => 'Ce type de panier n’existe pas dans ce Jardin.',
            'besoins.*.nombre_paniers.integer' => 'Le nombre de paniers doit être un nombre entier.',
            'besoins.*.nombre_paniers.min' => 'Le nombre de paniers ne peut pas être négatif.',
            'besoins.*.nombre_paniers.max' => 'Le nombre de paniers dépasse la limite autorisée.',
        ];
    }
}
