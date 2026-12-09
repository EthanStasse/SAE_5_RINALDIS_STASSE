<?php

namespace App\Api\Paniers;

use App\Models\Composition;
use App\Models\Periode;

/**
 * Une période dont la composition est validée est figée : ni modification,
 * ni suppression, ni changement de son stock ou de ses besoins (409).
 */
final class EtatPeriode
{
    public const MESSAGE_VALIDEE = 'La composition de cette période est validée : la période, son stock et ses besoins ne peuvent plus être modifiés.';

    public static function estValidee(Periode $periode): bool
    {
        return Composition::query()
            ->where('periode_id', $periode->id)
            ->whereNotNull('valide_le')
            ->exists();
    }

    /** Arrête la requête avec un 409 si la période est figée. */
    public static function refuserSiValidee(Periode $periode): void
    {
        if (self::estValidee($periode)) {
            abort(409, self::MESSAGE_VALIDEE);
        }
    }
}
