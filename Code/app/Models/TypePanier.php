<?php

namespace App\Models;

use App\Models\Concerns\AppartientAStructure;
use Database\Factories\TypePanierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TypePanier extends Model
{
    use AppartientAStructure;

    /** @use HasFactory<TypePanierFactory> */
    use HasFactory;

    protected $table = 'types_paniers';

    protected $fillable = [
        'structure_id',
        'nom',
        'prix_cible',
    ];

    protected function casts(): array
    {
        return [
            'prix_cible' => 'decimal:2',
        ];
    }
}
