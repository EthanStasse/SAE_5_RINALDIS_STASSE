<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Serre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Serre
 */
class SerreResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'emplacement' => $this->emplacement,
            'nombre_boitiers' => $this->whenCounted('boitiers'),
            'alertes_ouvertes' => $this->whenCounted('alertes_ouvertes'),
            'cree_le' => $this->created_at?->toIso8601String(),
            'modifie_le' => $this->updated_at?->toIso8601String(),
        ];
    }
}
