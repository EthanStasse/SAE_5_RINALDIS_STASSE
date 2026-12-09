<?php

namespace App\Policies;

use App\Models\Boitier;
use App\Models\User;

/**
 * Droits sur les boîtiers : « parametrer-structure » pour tout, comme la page
 * des boîtiers du site. Un jeton de boîtier donne le droit d'écrire des mesures.
 */
class BoitierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }

    public function view(User $user, Boitier $boitier): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }

    public function update(User $user, Boitier $boitier): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }

    public function delete(User $user, Boitier $boitier): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }

    public function regenererJeton(User $user, Boitier $boitier): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }

    public function revoquer(User $user, Boitier $boitier): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }
}
