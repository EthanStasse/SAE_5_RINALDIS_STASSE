<?php

namespace App\Policies;

use App\Models\JournalConnexion;
use App\Models\User;

/**
 * Journal des connexions (EF-D-11) : lecture seule, « voir-audit ».
 * Les lignes visibles (Jardin courant ou tout le réseau) sont choisies par
 * App\Http\Controllers\Api\V1\Securite\JournalConnexionController.
 */
class JournalConnexionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('voir-audit');
    }

    public function view(User $user, JournalConnexion $ligne): bool
    {
        return $user->checkPermissionTo('voir-audit');
    }
}
