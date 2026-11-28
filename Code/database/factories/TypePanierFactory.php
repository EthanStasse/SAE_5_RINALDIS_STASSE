<?php

namespace Database\Factories;

use App\Models\Structure;
use App\Models\TypePanier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TypePanier>
 */
class TypePanierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'structure_id' => Structure::factory(),
            'nom' => 'Panier simple',
            'prix_cible' => '13.80',
        ];
    }
}
