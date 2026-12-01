<?php

use App\Paniers\ComposeurPaniers;
use App\Paniers\LegumeDisponible;
use App\Paniers\TypeDemande;

describe('composition de paniers (EF-A-06, EF-A-08)', function () {
    it('compose un cas minimal calculé à la main', function () {
        $legume = new LegumeDisponible(
            id: 1,
            prixCentimes: 200,
            pasMilliemes: 500,
            stockMilliemes: 10_000,
        );
        $type = new TypeDemande(
            id: 1,
            prixCibleCentimes: 500,
            nombrePaniers: 2,
        );

        $resultat = (new ComposeurPaniers)->composer([$legume], [$type], 0);

        expect($resultat->reussi)->toBeTrue()
            ->and($resultat->pasParTypeEtLegume[1][1])->toBe(5)
            ->and($resultat->valeurPanierCentimes[1])->toBe(500)
            ->and($resultat->stockRestantMilliemes[1])->toBe(5_000)
            ->and($resultat->resteValeurMilliemeCentimes)->toBe(1_000_000);
    });
});
