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

    it('compose les données US-A1 sans dépasser les cibles ni le stock', function () {
        $legumes = [
            new LegumeDisponible(id: 1, prixCentimes: 180, pasMilliemes: 100, stockMilliemes: 120_000),
            new LegumeDisponible(id: 2, prixCentimes: 150, pasMilliemes: 100, stockMilliemes: 150_000),
            new LegumeDisponible(id: 3, prixCentimes: 220, pasMilliemes: 100, stockMilliemes: 80_000),
            new LegumeDisponible(id: 4, prixCentimes: 300, pasMilliemes: 100, stockMilliemes: 60_000),
        ];
        $types = [
            new TypeDemande(id: 1, prixCibleCentimes: 1_380, nombrePaniers: 25),
            new TypeDemande(id: 2, prixCibleCentimes: 2_370, nombrePaniers: 15),
        ];
        $composeur = new ComposeurPaniers;

        $resultat = $composeur->composer($legumes, $types, 10);
        $autreResultat = $composeur->composer($legumes, $types, 10);

        expect($resultat->reussi)->toBeTrue()
            ->and($resultat->valeurPanierMilliemeCentimes[1])->toBeBetween(1_380_000, 1_518_000)
            ->and($resultat->valeurPanierMilliemeCentimes[2])->toBeBetween(2_370_000, 2_607_000)
            ->and($resultat->resteValeurMilliemeCentimes)->toBeLessThanOrEqual(9_650_000)
            ->and($resultat->pasParTypeEtLegume)->toHaveCount(2)
            ->and($autreResultat->pasParTypeEtLegume)->toBe($resultat->pasParTypeEtLegume)
            ->and($autreResultat->valeurPanierMilliemeCentimes)->toBe($resultat->valeurPanierMilliemeCentimes)
            ->and($autreResultat->stockRestantMilliemes)->toBe($resultat->stockRestantMilliemes);

        foreach ($types as $type) {
            $valeurCalculee = 0;

            foreach ($legumes as $legume) {
                $pas = $resultat->pasParTypeEtLegume[$type->id][$legume->id];
                $valeurCalculee += $pas * $legume->prixCentimes * $legume->pasMilliemes;
            }

            expect($valeurCalculee)->toBe($resultat->valeurPanierMilliemeCentimes[$type->id]);
        }

        foreach ($legumes as $legume) {
            $quantiteConsommee = 0;

            foreach ($types as $type) {
                $pas = $resultat->pasParTypeEtLegume[$type->id][$legume->id];
                $quantiteConsommee += $pas * $type->nombrePaniers * $legume->pasMilliemes;
            }

            expect($quantiteConsommee)->toBeLessThanOrEqual($legume->stockMilliemes);
        }
    });
});
