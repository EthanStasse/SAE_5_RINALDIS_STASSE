<?php

namespace App\Models;

use App\Models\Concerns\AppartientAStructure;
use Database\Factories\LegumeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Legume extends Model
{
    use AppartientAStructure;

    /** @use HasFactory<LegumeFactory> */
    use HasFactory;

    protected $table = 'legumes';

    protected $fillable = [
        'structure_id',
        'nom',
        'unite',
        'prix_unitaire',
        'pas',
    ];

    protected function casts(): array
    {
        return [
            'prix_unitaire' => 'decimal:2',
            'pas' => 'decimal:3',
        ];
    }
}
