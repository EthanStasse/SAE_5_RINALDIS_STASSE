<?php

namespace App\Policies;

use App\Models\User;

/**
 * Gestion des comptes d'un Jardin par l'API : « gerer-comptes », comme la
 * création de compte du site. Les règles de moindre privilège (pas ses propres
 * rôles, pas d'administrateur du réseau sans « gerer-structures ») sont dans
 * App\Api\Comptes\ComptesDuJardin et les contrôleurs.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('gerer-comptes');
    }

    public function view(User $user, User $compte): bool
    {
        return $user->checkPermissionTo('gerer-comptes');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('gerer-comptes');
    }

    public function update(User $user, User $compte): bool
    {
        return $user->checkPermissionTo('gerer-comptes');
    }

    public function delete(User $user, User $compte): bool
    {
        return $user->checkPermissionTo('gerer-comptes');
    }
}
