<?php

namespace App\Paniers;

final readonly class TypeDemande
{
    public function __construct(
        public int $id,
        public int $prixCibleCentimes,
        public int $nombrePaniers,
    ) {
        if ($id <= 0 || $prixCibleCentimes <= 0 || $nombrePaniers <= 0) {
            throw new \InvalidArgumentException('Données de demande de paniers invalides.');
        }
    }
}
