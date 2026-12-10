<?php

namespace App\Http\Resources\Api\V1;

use App\Models\JournalConnexion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Une ligne du journal des connexions : les mêmes informations que la page du site.
 *
 * @mixin JournalConnexion
 */
class JournalConnexionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evenement' => $this->evenement,
            'evenement_libelle' => $this->libelle(),
            'ip' => $this->ip,
            'date' => $this->created_at->toIso8601String(),
            // null : adresse inconnue, ou compte supprimé depuis.
            'compte' => $this->user === null ? null : [
                'id' => $this->user->id,
                'nom' => $this->user->name,
                'email' => $this->user->email,
            ],
        ];
    }
}
