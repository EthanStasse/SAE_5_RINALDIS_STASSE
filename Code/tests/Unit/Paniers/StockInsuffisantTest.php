<?php

use App\Paniers\ComposeurPaniers;
use App\Paniers\FormateurMontant;
use App\Paniers\LegumeDisponible;
use App\Paniers\TypeDemande;

describe('stock total insuffisant (EF-A-11, US-A2)', function () {
    it('détecte 100,50 € de manque quand le stock vaut 600 €', function () {
        $legumes = [
            new LegumeDisponible(id: 1, prixCentimes: 180, pasMilliemes: 100, stockMilliemes: 120_000),
            new LegumeDisponible(id: 2, prixCentimes: 150, pasMilliemes: 100, stockMilliemes: 120_000),
            new LegumeDisponible(id: 3, prixCentimes: 220, pasMilliemes: 100, stockMilliemes: 60_000),
            new LegumeDisponible(id: 4, prixCentimes: 300, pasMilliemes: 100, stockMilliemes: 24_000),
        ];
        $types = [
            new TypeDemande(id: 1, prixCibleCentimes: 1_380, nombrePaniers: 25),
            new TypeDemande(id: 2, prixCibleCentimes: 2_370, nombrePaniers: 15),
        ];

        $resultat = (new ComposeurPaniers)->composer($legumes, $types, 10);

        expect($resultat->reussi)->toBeFalse()
            ->and($resultat->raisonEchec)->toBe('stock_total_insuffisant')
            ->and($resultat->manqueCentimes)->toBe(10_050);
    });

    it('formate le message de manque avec la virgule française', function () {
        expect(FormateurMontant::messageStockTotalInsuffisant(10_050))
            ->toContain('il manque au moins 100,50 € de légumes');
    });

    it('ne signale pas de manque lorsque le stock égale exactement les cibles', function () {
        $legumes = [
            new LegumeDisponible(id: 1, prixCentimes: 1_000, pasMilliemes: 1_000, stockMilliemes: 10_000),
        ];
        $types = [
            new TypeDemande(id: 1, prixCibleCentimes: 5_000, nombrePaniers: 2),
        ];

        $resultat = (new ComposeurPaniers)->composer($legumes, $types, 10);

        expect($resultat->reussi)->toBeTrue()
            ->and($resultat->raisonEchec)->toBeNull()
            ->and($resultat->manqueCentimes)->toBe(0);
    });
});

describe('stock suffisant mais quantités inadéquates', function () {
    it('signale 100 centimes de manque par panier et ne retourne pas de composition partielle', function () {
        $legumes = [
            new LegumeDisponible(id: 1, prixCentimes: 200, pasMilliemes: 1_000, stockMilliemes: 5_000),
            new LegumeDisponible(id: 2, prixCentimes: 400, pasMilliemes: 1_000, stockMilliemes: 1_000),
        ];
        $types = [
            new TypeDemande(id: 1, prixCibleCentimes: 500, nombrePaniers: 2),
        ];

        $resultat = (new ComposeurPaniers)->composer($legumes, $types, 10);

        expect($resultat->reussi)->toBeFalse()
            ->and($resultat->raisonEchec)->toBe('quantites_inadaptees')
            ->and($resultat->manqueCentimesParType)->toBe([1 => 100])
            ->and($resultat->manqueCentimes)->toBe(200)
            ->and($resultat->pasParTypeEtLegume)->toBe([])
            ->and($resultat->valeurPanierCentimes)->toBe([])
            ->and($resultat->valeurPanierMilliemeCentimes)->toBe([])
            ->and($resultat->stockRestantMilliemes)->toBe([1 => 5_000, 2 => 1_000]);
    });
});
