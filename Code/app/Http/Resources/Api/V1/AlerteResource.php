<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Alerte;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Alerte
 */
class AlerteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'serre_id' => $this->serre_id,
            'boitier_id' => $this->boitier_id,
            'type' => $this->type->value,
            'type_libelle' => $this->type->libelle(),
            'grandeur' => $this->grandeur?->value,
            'valeur' => $this->valeur,
            'message' => $this->message,
            'ouverte' => $this->estOuverte(),
            'debut_le' => $this->debut_le->toIso8601String(),
            'fin_le' => $this->fin_le?->toIso8601String(),
            'notifiee_le' => $this->notifiee_le?->toIso8601String(),
        ];
    }
}
