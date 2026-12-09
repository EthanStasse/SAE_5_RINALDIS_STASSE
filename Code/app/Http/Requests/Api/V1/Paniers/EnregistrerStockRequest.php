<?php

namespace App\Http\Requests\Api\V1\Paniers;

use App\Api\Paniers\EtatPeriode;
use App\Models\Periode;
use App\Support\StructureCourante;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /periodes/{periode}/stock
 * Corps : { "stock": [ {"legume_id": 1, "quantite": "120.5"}, ... ] }
 *
 * Règles et messages recopiés de PagePeriode::rules() (quantitesStock.*) ;
 * virgule décimale acceptée. Un légume d'un autre Jardin est refusé (422).
 * Période validée : 409.
 */
class EnregistrerStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $periode = $this->route('periode');

        if (! $periode instanceof Periode || ! $this->user()?->can('update', $periode)) {
            return false;
        }

        EtatPeriode::refuserSiValidee($periode);

        return true;
    }

    protected function prepareForValidation(): void
    {
        $stock = $this->input('stock');

        if (! is_array($stock)) {
            return;
        }

        foreach ($stock as $i => $ligne) {
            if (is_array($ligne) && isset($ligne['quantite']) && is_string($ligne['quantite'])) {
                $stock[$i]['quantite'] = str_replace(',', '.', trim($ligne['quantite']));
            }
        }

        $this->merge(['stock' => $stock]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'stock' => ['present', 'array', 'list'],
            'stock.*' => ['array:legume_id,quantite'],
            'stock.*.legume_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('legumes', 'id')->where('structure_id', app(StructureCourante::class)->id()),
            ],
            'stock.*.quantite' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:9999999.999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stock.present' => 'La liste « stock » est obligatoire (elle peut être vide).',
            'stock.array' => 'Le stock doit être une liste de lignes {legume_id, quantite}.',
            'stock.list' => 'Le stock doit être une liste de lignes {legume_id, quantite}.',
            'stock.*.array' => 'Chaque ligne de stock doit être un objet {legume_id, quantite}.',
            'stock.*.legume_id.required' => 'Le légume est obligatoire.',
            'stock.*.legume_id.distinct' => 'Ce légume apparaît deux fois.',
            'stock.*.legume_id.exists' => 'Ce légume n’existe pas dans ce Jardin.',
            'stock.*.quantite.numeric' => 'La quantité doit être un nombre.',
            'stock.*.quantite.decimal' => 'La quantité ne peut pas avoir plus de trois décimales.',
            'stock.*.quantite.min' => 'La quantité ne peut pas être négative.',
            'stock.*.quantite.max' => 'La quantité dépasse la limite autorisée.',
        ];
    }
}
