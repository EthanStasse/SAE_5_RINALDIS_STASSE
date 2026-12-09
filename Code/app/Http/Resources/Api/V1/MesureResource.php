<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Mesure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Une mesure. Une grandeur vaut null si son capteur était en erreur.
 *
 * @mixin Mesure
 */
class MesureResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'serre_id' => $this->serre_id,
            'boitier_id' => $this->boitier_id,
            'mesure_le' => $this->mesure_le->toIso8601String(),
            'temperature' => $this->temperature,
            'humidite' => $this->humidite,
            'luminosite' => $this->luminosite,
            'recu_le' => $this->recu_le->toIso8601String(),
        ];
    }
}
