<?php

namespace App\Models;

use App\Exceptions\CompositionValideeException;
use App\Models\Concerns\AppartientAStructure;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Composition extends Model
{
    use AppartientAStructure;
    use HasFactory;

    protected $table = 'compositions';

    protected $fillable = [
        'structure_id',
        'periode_id',
        'tolerance_pourcent',
        'valide_le',
        'valide_par',
    ];

    protected function casts(): array
    {
        return [
            'tolerance_pourcent' => 'decimal:2',
            'valide_le' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Composition $composition): void {
            if ($composition->getRawOriginal('valide_le') !== null) {
                throw new CompositionValideeException('Une composition validée ne peut pas être modifiée.');
            }
        });

        static::deleting(function (Composition $composition): void {
            if ($composition->valide_le !== null) {
                throw new CompositionValideeException('Une composition validée ne peut pas être supprimée.');
            }
        });
    }

    /**
     * @return BelongsTo<Periode, $this>
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    /**
     * @return HasMany<LigneComposition, $this>
     */
    public function lignes(): HasMany
    {
        return $this->hasMany(LigneComposition::class);
    }
}
