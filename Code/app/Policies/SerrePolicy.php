<?php

namespace App\Policies;

use App\Models\Serre;
use App\Models\User;

/**
 * Droits sur les serres, identiques à ceux du site (module C) :
 * lecture « voir-serres », gestion « parametrer-structure », seuils « gerer-seuils ».
 *
 * L'appartenance au Jardin n'est pas vérifiée ici : une serre d'un autre Jardin
 * est déjà introuvable (filtre AppartientAStructure, réponse 404).
 */
class SerrePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('voir-serres');
    }

    public function view(User $user, Serre $serre): bool
    {
        return $user->checkPermissionTo('voir-serres');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }

    public function update(User $user, Serre $serre): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }

    public function delete(User $user, Serre $serre): bool
    {
        return $user->checkPermissionTo('parametrer-structure');
    }

    public function voirSeuils(User $user, Serre $serre): bool
    {
        return $user->checkPermissionTo('voir-serres');
    }

    public function modifierSeuils(User $user, Serre $serre): bool
    {
        return $user->checkPermissionTo('gerer-seuils');
    }
}
