<?php

namespace App\Policies;

use App\Models\Periode;
use App\Models\User;

/**
 * Droits sur les périodes et leur contenu (stock, besoins, calcul, validation),
 * comme le site : lecture « voir-paniers », tout le reste « gerer-paniers ».
 * Le blocage d'une période validée (409) est vérifié à part.
 */
class PeriodePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('voir-paniers');
    }

    public function view(User $user, Periode $periode): bool
    {
        return $user->checkPermissionTo('voir-paniers');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function update(User $user, Periode $periode): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function delete(User $user, Periode $periode): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function calculer(User $user, Periode $periode): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function valider(User $user, Periode $periode): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }
}
