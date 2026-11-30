<?php

namespace App\Models;

use App\Models\Concerns\AppartientAStructure;
use Database\Factories\PeriodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Periode extends Model
{
    use AppartientAStructure;

    /** @use HasFactory<PeriodeFactory> */
    use HasFactory;

    protected $table = 'periodes';

    protected $fillable = [
        'structure_id',
        'type',
        'debut',
        'fin',
        'tolerance_pourcent',
    ];

    protected $attributes = [
        'tolerance_pourcent' => '10.00',
    ];

    protected function casts(): array
    {
        return [
            'debut' => 'immutable_date',
            'fin' => 'immutable_date',
            'tolerance_pourcent' => 'decimal:2',
        ];
    }
}
