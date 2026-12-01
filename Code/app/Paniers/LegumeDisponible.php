<?php

namespace App\Paniers;

final readonly class LegumeDisponible
{
    public function __construct(
        public int $id,
        public int $prixCentimes,
        public int $pasMilliemes,
        public int $stockMilliemes,
    ) {
        if ($id <= 0 || $prixCentimes <= 0 || $pasMilliemes <= 0 || $stockMilliemes < 0) {
            throw new \InvalidArgumentException('Données de légume disponible invalides.');
        }
    }
}
