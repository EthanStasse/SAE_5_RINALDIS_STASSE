<?php

use App\Paniers\ComposeurPaniers;
use App\Paniers\LegumeDisponible;
use App\Paniers\TypeDemande;

describe('optimisation locale (EF-A-09)', function () {
    it('ne laisse pas plus de reste que le glouton seul sur US-A1', function () {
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

        $glouton = $composeur->composer($legumes, $types, 10, optimiser: false);
        $optimise = $composeur->composer($legumes, $types, 10);

        expect($glouton->reussi)->toBeTrue()
            ->and($optimise->reussi)->toBeTrue()
            ->and($optimise->resteValeurMilliemeCentimes)->toBeLessThanOrEqual($glouton->resteValeurMilliemeCentimes)
            ->and($optimise->resteValeurMilliemeCentimes)->toBeGreaterThanOrEqual(2_645_000)
            ->and($optimise->valeurPanierMilliemeCentimes[1])->toBeBetween(1_380_000, 1_518_000)
            ->and($optimise->valeurPanierMilliemeCentimes[2])->toBeBetween(2_370_000, 2_607_000);

        $stockConsommeParLegume = array_fill_keys(array_map(
            fn (LegumeDisponible $legume): int => $legume->id,
            $legumes,
        ), 0);

        foreach ($types as $type) {
            foreach ($legumes as $legume) {
                $pas = $optimise->pasParTypeEtLegume[$type->id][$legume->id];
                $stockConsommeParLegume[$legume->id] += $pas * $type->nombrePaniers * $legume->pasMilliemes;
            }
        }

        foreach ($legumes as $legume) {
            expect($stockConsommeParLegume[$legume->id])->toBeLessThanOrEqual($legume->stockMilliemes);
        }
    });

    it('échange un pas moins cher contre un pas plus cher dans la tolérance', function () {
        $legumes = [
            new LegumeDisponible(id: 1, prixCentimes: 100, pasMilliemes: 1_000, stockMilliemes: 100_000),
            new LegumeDisponible(id: 2, prixCentimes: 150, pasMilliemes: 1_000, stockMilliemes: 1_000),
        ];
        $types = [
            new TypeDemande(id: 1, prixCibleCentimes: 500, nombrePaniers: 1),
        ];
        $composeur = new ComposeurPaniers;

        $glouton = $composeur->composer($legumes, $types, 10, optimiser: false);
        $optimise = $composeur->composer($legumes, $types, 10);

        expect($optimise->reussi)->toBeTrue()
            ->and($optimise->pasParTypeEtLegume[1])->toBe([1 => 4, 2 => 1])
            ->and($optimise->valeurPanierMilliemeCentimes[1])->toBe(550_000)
            ->and($optimise->resteValeurMilliemeCentimes)->toBeLessThan($glouton->resteValeurMilliemeCentimes);
    });

    it('refuse un échange qui dépasserait la tolérance', function () {
        $legumes = [
            new LegumeDisponible(id: 1, prixCentimes: 100, pasMilliemes: 1_000, stockMilliemes: 100_000),
            new LegumeDisponible(id: 2, prixCentimes: 160, pasMilliemes: 1_000, stockMilliemes: 1_000),
        ];
        $types = [
            new TypeDemande(id: 1, prixCibleCentimes: 500, nombrePaniers: 1),
        ];
        $composeur = new ComposeurPaniers;

        $glouton = $composeur->composer($legumes, $types, 10, optimiser: false);
        $optimise = $composeur->composer($legumes, $types, 10);

        expect($optimise->reussi)->toBeTrue()
            ->and($optimise->pasParTypeEtLegume)->toBe($glouton->pasParTypeEtLegume)
            ->and($optimise->valeurPanierMilliemeCentimes)->toBe($glouton->valeurPanierMilliemeCentimes)
            ->and($optimise->resteValeurMilliemeCentimes)->toBe($glouton->resteValeurMilliemeCentimes);
    });

    it('compose 30 légumes et 5 types de paniers en moins de 10 secondes', function () {
        mt_srand(42);
        $legumes = [];

        for ($i = 1; $i <= 30; $i++) {
            $legumes[] = new LegumeDisponible($i, mt_rand(80, 600), 100, mt_rand(50, 300) * 1_000);
        }

        $types = [];

        foreach ([1 => 1_200, 2 => 1_900, 3 => 2_400, 4 => 3_100, 5 => 3_800] as $id => $cible) {
            $types[] = new TypeDemande($id, $cible, mt_rand(10, 30));
        }

        $debut = hrtime(true);
        $resultat = (new ComposeurPaniers)->composer($legumes, $types, 10);
        $secondes = (hrtime(true) - $debut) / 1e9;

        expect($resultat->reussi)->toBeTrue()
            ->and($secondes)->toBeLessThan(10.0);

        $stockConsommeParLegume = array_fill_keys(array_map(
            fn (LegumeDisponible $legume): int => $legume->id,
            $legumes,
        ), 0);

        foreach ($types as $type) {
            expect($resultat->valeurPanierMilliemeCentimes[$type->id])
                ->toBeBetween(
                    $type->prixCibleCentimes * 1_000,
                    $type->prixCibleCentimes * 1_100,
                );

            foreach ($legumes as $legume) {
                $stockConsommeParLegume[$legume->id] += $resultat->pasParTypeEtLegume[$type->id][$legume->id]
                    * $type->nombrePaniers
                    * $legume->pasMilliemes;
            }
        }

        foreach ($legumes as $legume) {
            expect($stockConsommeParLegume[$legume->id])->toBeLessThanOrEqual($legume->stockMilliemes);
        }
    });
});
