<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Boitier;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un boîtier, sans son empreinte de jeton (jamais renvoyée). Le jeton en clair
 * n'est ajouté qu'à la création et à la régénération (avecJeton()).
 *
 * @mixin Boitier
 */
class BoitierResource extends JsonResource
{
    private ?string $jeton = null;

    public function avecJeton(string $jeton): static
    {
        $this->jeton = $jeton;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'serre_id' => $this->serre_id,
            'nom' => $this->nom,
            'jeton_prefixe' => $this->jeton_prefixe,
            'revoque' => $this->estRevoque(),
            'revoque_le' => self::iso($this->revoque_le),
            'derniere_communication_le' => self::iso($this->derniere_communication_le),
            'cree_le' => $this->created_at?->toIso8601String(),
            'modifie_le' => $this->updated_at?->toIso8601String(),
            // Affiché une seule fois : la base n'en garde que l'empreinte.
            'jeton' => $this->when($this->jeton !== null, $this->jeton),
        ];
    }

    /** Date au format ISO 8601 (casts immutable_datetime du modèle), ou null. */
    private static function iso(mixed $date): ?string
    {
        return $date instanceof DateTimeInterface ? $date->format(DateTimeInterface::ATOM) : null;
    }
}
