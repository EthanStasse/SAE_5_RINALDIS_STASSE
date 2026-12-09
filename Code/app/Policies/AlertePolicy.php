<?php

namespace App\Policies;

use App\Models\Alerte;
use App\Models\User;

/**
 * Alertes des serres : lecture seule (« voir-serres »). Elles sont ouvertes et
 * fermées par la surveillance automatique, jamais à la main.
 */
class AlertePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('voir-serres');
    }

    public function view(User $user, Alerte $alerte): bool
    {
        return $user->checkPermissionTo('voir-serres');
    }
}
