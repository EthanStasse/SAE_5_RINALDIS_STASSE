<?php

namespace App\Policies;

use App\Models\Composition;
use App\Models\User;

/**
 * Compositions : lecture « voir-paniers » (historique). Une composition est
 * créée par la validation d'une période ; une composition validée est figée.
 */
class CompositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('voir-paniers');
    }

    public function view(User $user, Composition $composition): bool
    {
        return $user->checkPermissionTo('voir-paniers');
    }

    public function update(User $user, Composition $composition): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }

    public function delete(User $user, Composition $composition): bool
    {
        return $user->checkPermissionTo('gerer-paniers');
    }
}
