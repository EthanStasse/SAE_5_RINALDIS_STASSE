<?php

namespace App\Policies;

use App\Models\TypePanier;
use App\Models\User;

/**
 * Droits sur les types de paniers : « gerer-paniers » pour tout, comme la page du site.
 */
class TypePanierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function view(User $user, TypePanier $modele): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function update(User $user, TypePanier $modele): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function delete(User $user, TypePanier $modele): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }
}
