<?php

namespace App\Paniers;

final readonly class ResultatComposition
{
    /**
     * @param  array<int, array<int, int>>  $pasParTypeEtLegume
     * @param  array<int, int>  $valeurPanierCentimes
     * @param  array<int, int>  $stockRestantMilliemes
     * @param  array<int, int>  $valeurPanierMilliemeCentimes
     * @param  array<int, int>  $manqueCentimesParType  Manque par panier, indexé par type
     */
    public function __construct(
        public bool $reussi,
        public array $pasParTypeEtLegume,
        public array $valeurPanierCentimes,
        public array $stockRestantMilliemes,
        public int $resteValeurMilliemeCentimes,
        public array $valeurPanierMilliemeCentimes,
        public ?string $raisonEchec = null,
        public ?int $manqueCentimes = null,
        public array $manqueCentimesParType = [],
    ) {}
}
