<?php

namespace App\Api\Paniers;

/**
 * Conversions exactes entre les décimaux de la base (chaînes « 13.80 »,
 * « 0.100 ») et des entiers (centimes, millièmes), sans passer par des float.
 *
 * versEntier() est recopiée de PagePeriode::decimalEnEntier() et
 * ValiderComposition::decimalEnEntier() (méthodes privées). Les sorties sont des
 * décimaux à point (« 13.80 »), et non au format français de l'écran (« 13,80 € »).
 */
final class Montants
{
    public static function versEntier(string $nombre, int $decimales): int
    {
        [$entier, $fraction] = array_pad(explode('.', $nombre, 2), 2, '');
        $fraction = str_pad(substr($fraction, 0, $decimales), $decimales, '0');

        return ((int) $entier * (10 ** $decimales)) + (int) $fraction;
    }

    /** 1380 → « 13.80 », -10 → « -0.10 ». */
    public static function centimes(int $centimes): string
    {
        $signe = $centimes < 0 ? '-' : '';
        $centimes = abs($centimes);

        return sprintf('%s%d.%02d', $signe, intdiv($centimes, 100), $centimes % 100);
    }

    /** 1200 → « 1.200 ». */
    public static function milliemes(int $milliemes): string
    {
        return sprintf('%d.%03d', intdiv($milliemes, 1_000), $milliemes % 1_000);
    }
}
