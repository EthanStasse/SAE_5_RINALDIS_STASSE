<?php

namespace App\Paniers;

final class ComposeurPaniers
{
    /**
     * @param  list<LegumeDisponible>  $legumes
     * @param  list<TypeDemande>  $types
     */
    public function composer(array $legumes, array $types, int $tolerancePourcent): ResultatComposition
    {
        usort($legumes, fn (LegumeDisponible $a, LegumeDisponible $b): int => $a->id <=> $b->id);
        usort(
            $types,
            fn (TypeDemande $a, TypeDemande $b): int => ($b->prixCibleCentimes <=> $a->prixCibleCentimes)
                ?: ($a->id <=> $b->id),
        );

        $stockInitialMilliemes = [];
        $valeurStockMilliemeCentimes = 0;

        foreach ($legumes as $legume) {
            $stockInitialMilliemes[$legume->id] = $legume->stockMilliemes;
            $valeurStockMilliemeCentimes += $legume->stockMilliemes * $legume->prixCentimes;
        }

        $valeurCibleMilliemeCentimes = 0;

        foreach ($types as $type) {
            $valeurCibleMilliemeCentimes += $type->prixCibleCentimes * $type->nombrePaniers * 1_000;
        }

        if ($valeurStockMilliemeCentimes < $valeurCibleMilliemeCentimes) {
            $manqueMilliemeCentimes = $valeurCibleMilliemeCentimes - $valeurStockMilliemeCentimes;

            return new ResultatComposition(
                reussi: false,
                pasParTypeEtLegume: [],
                valeurPanierCentimes: [],
                stockRestantMilliemes: $stockInitialMilliemes,
                resteValeurMilliemeCentimes: $valeurStockMilliemeCentimes,
                valeurPanierMilliemeCentimes: [],
                raisonEchec: 'stock_total_insuffisant',
                manqueCentimes: intdiv($manqueMilliemeCentimes + 999, 1_000),
            );
        }

        $pasDisponibles = [];

        foreach ($legumes as $legume) {
            $pasDisponibles[$legume->id] = intdiv($legume->stockMilliemes, $legume->pasMilliemes);
        }

        $pasParTypeEtLegume = [];
        $valeurPanierMilliemeCentimes = [];
        $manqueCentimesParType = [];
        $manqueCentimes = 0;
        $reussi = true;

        foreach ($types as $type) {
            $pasParTypeEtLegume[$type->id] = array_fill_keys(
                array_map(fn (LegumeDisponible $legume): int => $legume->id, $legumes),
                0,
            );
            $valeur = 0;
            $cibleMilliemeCentimes = $type->prixCibleCentimes * 1_000;
            $maximumMilliemeCentimes = intdiv(
                $cibleMilliemeCentimes * (100 + $tolerancePourcent),
                100,
            );

            while ($valeur < $cibleMilliemeCentimes) {
                $candidat = null;
                $valeurRestanteMaximale = -1;

                foreach ($legumes as $legume) {
                    if ($pasDisponibles[$legume->id] < $type->nombrePaniers) {
                        continue;
                    }

                    $valeurDuPas = $legume->prixCentimes * $legume->pasMilliemes;

                    if ($valeur + $valeurDuPas > $maximumMilliemeCentimes) {
                        continue;
                    }

                    $valeurRestante = $pasDisponibles[$legume->id] * $valeurDuPas;

                    if ($valeurRestante > $valeurRestanteMaximale) {
                        $candidat = $legume;
                        $valeurRestanteMaximale = $valeurRestante;
                    }
                }

                if ($candidat === null) {
                    $reussi = false;

                    break;
                }

                $pasDisponibles[$candidat->id] -= $type->nombrePaniers;
                $pasParTypeEtLegume[$type->id][$candidat->id]++;
                $valeur += $candidat->prixCentimes * $candidat->pasMilliemes;
            }

            $valeurPanierMilliemeCentimes[$type->id] = $valeur;

            if ($valeur < $cibleMilliemeCentimes) {
                $manqueMilliemeCentimes = $cibleMilliemeCentimes - $valeur;
                $manqueCentimesParType[$type->id] = intdiv($manqueMilliemeCentimes + 999, 1_000);
                $manqueCentimes += $manqueCentimesParType[$type->id] * $type->nombrePaniers;
            }
        }

        if (! $reussi) {
            return new ResultatComposition(
                reussi: false,
                pasParTypeEtLegume: [],
                valeurPanierCentimes: [],
                stockRestantMilliemes: $stockInitialMilliemes,
                resteValeurMilliemeCentimes: $valeurStockMilliemeCentimes,
                valeurPanierMilliemeCentimes: [],
                raisonEchec: 'quantites_inadaptees',
                manqueCentimes: $manqueCentimes,
                manqueCentimesParType: $manqueCentimesParType,
            );
        }

        $stockRestantMilliemes = [];
        $resteValeurMilliemeCentimes = 0;

        foreach ($legumes as $legume) {
            $pasConsommes = intdiv($legume->stockMilliemes, $legume->pasMilliemes)
                - $pasDisponibles[$legume->id];
            $stockRestant = $legume->stockMilliemes - ($pasConsommes * $legume->pasMilliemes);

            $stockRestantMilliemes[$legume->id] = $stockRestant;
            $resteValeurMilliemeCentimes += $stockRestant * $legume->prixCentimes;
        }

        $valeurPanierCentimes = [];

        foreach ($valeurPanierMilliemeCentimes as $typeId => $valeur) {
            $valeurPanierCentimes[$typeId] = intdiv($valeur + 500, 1_000);
        }

        return new ResultatComposition(
            reussi: $reussi,
            pasParTypeEtLegume: $pasParTypeEtLegume,
            valeurPanierCentimes: $valeurPanierCentimes,
            stockRestantMilliemes: $stockRestantMilliemes,
            resteValeurMilliemeCentimes: $resteValeurMilliemeCentimes,
            valeurPanierMilliemeCentimes: $valeurPanierMilliemeCentimes,
            raisonEchec: null,
            manqueCentimes: 0,
        );
    }
}
