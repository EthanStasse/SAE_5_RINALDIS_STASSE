<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Composition;
use App\Models\Legume;
use App\Models\LigneComposition;
use App\Models\TypePanier;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Une composition (historique) et, si elles sont chargées, ses lignes : pour
 * chaque type de panier et chaque légume, la quantité par panier et les prix
 * figés au moment de la validation.
 *
 * @mixin Composition
 */
class CompositionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $periode = $this->periode;
        $auteur = $this->validePar;

        return [
            'id' => $this->id,
            'periode' => $periode === null ? null : [
                'id' => $periode->id,
                'type' => $periode->type,
                'debut' => self::date($periode->debut, 'Y-m-d'),
                'fin' => self::date($periode->fin, 'Y-m-d'),
            ],
            'tolerance_pourcent' => (string) $this->tolerance_pourcent,
            'validee' => $this->valide_le !== null,
            'valide_le' => self::date($this->valide_le, DateTimeInterface::ATOM),
            'valide_par' => $auteur instanceof User ? ['id' => $auteur->id, 'nom' => $auteur->name] : null,
            'lignes' => $this->whenLoaded('lignes', fn () => $this->lignes->map(fn (LigneComposition $ligne): array => [
                'type_panier_id' => $ligne->type_panier_id,
                'type_panier' => $ligne->typePanier instanceof TypePanier ? $ligne->typePanier->nom : null,
                'legume_id' => $ligne->legume_id,
                'legume' => $ligne->legume instanceof Legume ? $ligne->legume->nom : null,
                'unite' => $ligne->legume instanceof Legume ? $ligne->legume->unite : null,
                'quantite' => (string) $ligne->quantite,
                'nombre_paniers' => $ligne->nombre_paniers,
                'prix_cible' => (string) $ligne->prix_cible,
                'prix_unitaire' => (string) $ligne->prix_unitaire,
            ])->values()->all()),
        ];
    }

    private static function date(mixed $date, string $format): ?string
    {
        return $date instanceof DateTimeInterface ? $date->format($format) : null;
    }
}
