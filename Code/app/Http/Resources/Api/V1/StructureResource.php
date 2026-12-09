<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Structure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un Jardin. Les coordonnées bancaires (BIC, IBAN, ICS), chiffrées en base,
 * ne sont jamais renvoyées : on indique seulement si elles sont renseignées.
 *
 * @mixin Structure
 */
class StructureResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom_commercial' => $this->nom_commercial,
            'raison_sociale' => $this->raison_sociale,
            'siege_social' => $this->siege_social,
            'adresse_gestion' => $this->adresse_gestion,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'contact_nom' => $this->contact_nom,
            'site_web' => $this->site_web,
            'siret' => $this->siret,
            'assujettie_tva' => (bool) $this->assujettie_tva,
            'modules_actifs' => $this->modules_actifs,
            'actif' => (bool) $this->actif,
            'bic_renseigne' => $this->getRawOriginal('bic') !== null,
            'iban_renseigne' => $this->getRawOriginal('iban') !== null,
            'ics_renseigne' => $this->getRawOriginal('ics') !== null,
            'cree_le' => $this->created_at?->toIso8601String(),
            'modifie_le' => $this->updated_at?->toIso8601String(),
        ];
    }
}
