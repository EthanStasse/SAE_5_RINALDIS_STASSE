<?php

namespace App\Paniers;

final class ComposeurPaniers
{
    private const MAX_TOURS_OPTIMISATION = 10_000;

    /**
     * @param  list<LegumeDisponible>  $legumes
     * @param  list<TypeDemande>  $types
     */
    public function composer(
        array $legumes,
        array $types,
        int $tolerancePourcent,
        bool $optimiser = true,
    ): ResultatComposition {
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

        if ($optimiser) {
            $toursOptimisation = 0;

            foreach ($types as $type) {
                $valeur = $valeurPanierMilliemeCentimes[$type->id];
                $cibleMilliemeCentimes = $type->prixCibleCentimes * 1_000;
                $maximumMilliemeCentimes = intdiv(
                    $cibleMilliemeCentimes * (100 + $tolerancePourcent),
                    100,
                );

                while (true) {
                    $meilleurGain = 0;
                    $legumeAjoute = null;
                    $legumeRemplace = null;

                    foreach ($legumes as $legume) {
                        if ($pasDisponibles[$legume->id] < $type->nombrePaniers) {
                            continue;
                        }

                        $gain = $legume->prixCentimes * $legume->pasMilliemes;

                        if (
                            $valeur + $gain <= $maximumMilliemeCentimes
                            && $gain > $meilleurGain
                        ) {
                            $meilleurGain = $gain;
                            $legumeAjoute = $legume;
                            $legumeRemplace = null;
                        }
                    }

                    foreach ($legumes as $legumeRemplaceCandidat) {
                        if ($pasParTypeEtLegume[$type->id][$legumeRemplaceCandidat->id] < 1) {
                            continue;
                        }

                        $valeurRetiree = $legumeRemplaceCandidat->prixCentimes
                            * $legumeRemplaceCandidat->pasMilliemes;

                        foreach ($legumes as $legumeAjouteCandidat) {
                            if (
                                $legumeAjouteCandidat->id === $legumeRemplaceCandidat->id
                                || $pasDisponibles[$legumeAjouteCandidat->id] < $type->nombrePaniers
                            ) {
                                continue;
                            }

                            $gain = ($legumeAjouteCandidat->prixCentimes * $legumeAjouteCandidat->pasMilliemes)
                                - $valeurRetiree;

                            if (
                                $gain <= $meilleurGain
                                || $valeur + $gain > $maximumMilliemeCentimes
                            ) {
                                continue;
                            }

                            $meilleurGain = $gain;
                            $legumeAjoute = $legumeAjouteCandidat;
                            $legumeRemplace = $legumeRemplaceCandidat;
                        }
                    }

                    if ($legumeAjoute === null) {
                        break;
                    }

                    $pasDisponibles[$legumeAjoute->id] -= $type->nombrePaniers;
                    $pasParTypeEtLegume[$type->id][$legumeAjoute->id]++;

                    if ($legumeRemplace !== null) {
                        $pasDisponibles[$legumeRemplace->id] += $type->nombrePaniers;
                        $pasParTypeEtLegume[$type->id][$legumeRemplace->id]--;
                    }

                    $valeur += $meilleurGain;
                    $toursOptimisation++;

                    if ($toursOptimisation > self::MAX_TOURS_OPTIMISATION) {
                        throw new \RuntimeException('La limite de tours d’optimisation des paniers a été dépassée.');
                    }
                }

                $valeurPanierMilliemeCentimes[$type->id] = $valeur;
            }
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
