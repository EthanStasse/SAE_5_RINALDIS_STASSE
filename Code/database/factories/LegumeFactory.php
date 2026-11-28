<?php

namespace Database\Factories;

use App\Models\Legume;
use App\Models\Structure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Legume>
 */
class LegumeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'structure_id' => Structure::factory(),
            'nom' => 'Légume '.fake()->unique()->numberBetween(1, 9999),
            'unite' => 'kg',
            'prix_unitaire' => '1.80',
            'pas' => '0.100',
        ];
    }
}
