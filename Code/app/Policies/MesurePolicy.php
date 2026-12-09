<?php

namespace App\Policies;

use App\Models\Mesure;
use App\Models\User;

/**
 * Droits sur les mesures. Une mesure n'est jamais créée ni modifiée par un
 * utilisateur (seuls les boîtiers en envoient) : pas de create ni d'update.
 * Suppression réservée aux administrateurs (« parametrer-structure »).
 */
class MesurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('voir-serres');
    }

    public function delete(User $user, Mesure $mesure): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }
}
