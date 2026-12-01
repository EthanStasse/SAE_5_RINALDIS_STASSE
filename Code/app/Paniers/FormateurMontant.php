<?php

namespace App\Paniers;

final class FormateurMontant
{
    public static function messageStockTotalInsuffisant(int $manqueCentimes): string
    {
        $euros = intdiv($manqueCentimes, 100);
        $centimes = $manqueCentimes % 100;

        return sprintf('il manque au moins %d,%02d € de légumes', $euros, $centimes);
    }
}
