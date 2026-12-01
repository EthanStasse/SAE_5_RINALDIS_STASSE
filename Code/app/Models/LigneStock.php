<?php

namespace App\Models;

use App\Models\Concerns\AppartientAStructure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneStock extends Model
{
    use AppartientAStructure;

    protected $table = 'lignes_stock';

    protected $fillable = [
        'structure_id',
        'periode_id',
        'legume_id',
        'quantite',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:3',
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
     * @return BelongsTo<Legume, $this>
     */
    public function legume(): BelongsTo
    {
        return $this->belongsTo(Legume::class);
    }
}
