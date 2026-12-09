<?php

namespace App\Policies;

use App\Models\Legume;
use App\Models\User;

/**
 * Droits sur les légumes : « gerer-paniers » pour tout, comme la page du site.
 */
class LegumePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function view(User $user, Legume $modele): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function update(User $user, Legume $modele): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function delete(User $user, Legume $modele): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }
}
