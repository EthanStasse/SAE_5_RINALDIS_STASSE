<?php

namespace App\Api\Comptes;

use App\Models\Structure;
use App\Models\User;
use App\Notifications\ActivationCompte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * EF-D-02 : création d'un compte par l'équipe du Jardin, pour l'API.
 * Logique recopiée de App\Http\Controllers\CompteController::store() :
 * mot de passe aléatoire que personne ne connaît, rôle dans le Jardin courant,
 * puis e-mail avec un lien d'activation (broker « activations », 72 h).
 */
final class CreationCompte
{
    public function creer(string $nom, string $email, string $role, int $structureId): User
    {
        $compte = DB::transaction(function () use ($nom, $email, $role, $structureId): User {
            $compte = User::query()->create([
                'name' => $nom,
                'email' => Str::lower($email),
                // Avant l'activation, le compte existe mais personne ne peut s'y connecter.
                'password' => Str::random(64),
                'actif' => true,
            ]);

            setPermissionsTeamId($structureId);
            $compte->assignRole($role);

            return $compte;
        });

        $jeton = Password::broker('activations')->createToken($compte);
        $jardin = Structure::query()->findOrFail($structureId)->nom_commercial;
        $compte->notify(new ActivationCompte($jeton, $jardin));

        return $compte;
    }
}
