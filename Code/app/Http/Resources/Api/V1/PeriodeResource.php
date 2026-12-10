<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Periode;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Une période. composition_validee_id est rempli par la requête du contrôleur
 * (sous-requête) : null tant que la période n'est pas validée.
 *
 * @mixin Periode
 */
class PeriodeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $compositionId = $this->getAttribute('composition_validee_id');

        return [
            'id' => $this->id,
            'type' => $this->type,
            'debut' => self::jour($this->debut),
            'fin' => self::jour($this->fin),
            'tolerance_pourcent' => (string) $this->tolerance_pourcent,
            'est_validee' => $compositionId !== null,
            'composition_validee_id' => $compositionId === null ? null : (int) $compositionId,
        ];
    }

    private static function jour(mixed $date): ?string
    {
        return $date instanceof DateTimeInterface ? $date->format('Y-m-d') : null;
    }
}
