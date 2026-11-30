<?php

namespace Database\Factories;

use App\Models\Periode;
use App\Models\Structure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Periode>
 */
class PeriodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'structure_id' => Structure::factory(),
            'type' => 'mois',
            'debut' => '2026-12-01',
            'fin' => '2026-12-31',
            'tolerance_pourcent' => '10.00',
        ];
    }
}
