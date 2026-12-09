<?php

namespace App\Policies;

use App\Models\Structure;
use App\Models\User;

/**
 * Gestion des Jardins (structures) : « gerer-structures », réservé à
 * l'administrateur du réseau.
 */
class StructurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('gerer-structures');
    }

    public function view(User $user, Structure $structure): bool
    {
        return $user->checkPermissionTo('gerer-structures');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('gerer-structures');
    }

    public function update(User $user, Structure $structure): bool
    {
        return $user->checkPermissionTo('gerer-structures');
    }

    public function delete(User $user, Structure $structure): bool
    {
        return $user->checkPermissionTo('gerer-structures');
    }
}
