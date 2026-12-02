<?php

namespace App\Models;

use App\Exceptions\CompositionValideeException;
use App\Models\Concerns\AppartientAStructure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneComposition extends Model
{
    use AppartientAStructure;

    protected $table = 'lignes_composition';

    protected $fillable = [
        'structure_id',
        'composition_id',
        'type_panier_id',
        'legume_id',
        'quantite',
        'nombre_paniers',
        'prix_cible',
        'prix_unitaire',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:3',
            'nombre_paniers' => 'integer',
            'prix_cible' => 'decimal:2',
            'prix_unitaire' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LigneComposition $ligne): void {
            /** @var Composition|null $composition */
            $composition = $ligne->composition()->first();
            if ($composition?->valide_le !== null) {
                throw new CompositionValideeException('La composition validée ne peut pas recevoir de nouvelle ligne.');
            }
        });

        static::updating(function (LigneComposition $ligne): void {
            /** @var Composition|null $composition */
            $composition = $ligne->composition()->first();
            if ($composition?->valide_le !== null) {
                throw new CompositionValideeException('Une ligne d’une composition validée ne peut pas être modifiée.');
            }
        });

        static::deleting(function (LigneComposition $ligne): void {
            /** @var Composition|null $composition */
            $composition = $ligne->composition()->first();
            if ($composition?->valide_le !== null) {
                throw new CompositionValideeException('Une ligne d’une composition validée ne peut pas être supprimée.');
            }
        });
    }

    /**
     * @return BelongsTo<Composition, $this>
     */
    public function composition(): BelongsTo
    {
        return $this->belongsTo(Composition::class);
    }

    public function typePanier(): BelongsTo
    {
        return $this->belongsTo(TypePanier::class);
    }

    public function legume(): BelongsTo
    {
        return $this->belongsTo(Legume::class);
    }
}
