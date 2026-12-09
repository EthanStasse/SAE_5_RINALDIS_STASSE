<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Legume;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un légume. Prix et pas en décimaux exacts (« 1.80 », « 0.100 »).
 *
 * @mixin Legume
 */
class LegumeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'unite' => $this->unite,
            'prix_unitaire' => (string) $this->prix_unitaire,
            'pas' => (string) $this->pas,
        ];
    }
}
