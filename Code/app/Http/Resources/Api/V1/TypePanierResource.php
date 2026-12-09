<?php

namespace App\Http\Resources\Api\V1;

use App\Models\TypePanier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un type de panier. Prix cible en décimal exact (« 13.80 »).
 *
 * @mixin TypePanier
 */
class TypePanierResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'prix_cible' => (string) $this->prix_cible,
        ];
    }
}
