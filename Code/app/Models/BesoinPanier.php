<?php

namespace App\Models;

use App\Models\Concerns\AppartientAStructure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BesoinPanier extends Model
{
    use AppartientAStructure;

    protected $table = 'besoins_paniers';

    protected $fillable = [
        'structure_id',
        'periode_id',
        'type_panier_id',
        'nombre_paniers',
    ];

    protected function casts(): array
    {
        return [
            'nombre_paniers' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Periode, $this>
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /**
     * @return BelongsTo<TypePanier, $this>
     */
    public function typePanier(): BelongsTo
    {
        return $this->belongsTo(TypePanier::class);
    }
}
