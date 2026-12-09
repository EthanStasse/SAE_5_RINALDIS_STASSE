<?php

namespace App\Api\Comptes;

use App\Http\Controllers\CompteController;
use App\Models\User;
use App\Support\StructureCourante;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as RequeteSql;
use Illuminate\Support\Facades\DB;

/**
 * Comptes du Jardin courant pour l'API : un compte « appartient » au Jardin
 * s'il y a au moins un rôle. La table users n'est pas filtrée par structure :
 * toute recherche de compte de l'API doit passer par ici, sinon un compte
 * d'un autre Jardin serait visible.
 */
final class ComptesDuJardin
{
    public static function structureId(): int
    {
        $id = app(StructureCourante::class)->id();
        abort_if($id === null, 403);

        return $id;
    }

    /**
     * @return Builder<User>
     */
    public static function requete(): Builder
    {
        return User::query()->whereIn('users.id', self::idsDuJardin(self::structureId()));
    }

    /** Le compte s'il a un rôle dans le Jardin courant, sinon 404. */
    public static function trouver(mixed $id): User
    {
        abort_unless(is_numeric($id), 404);

        return self::requete()->whereKey((int) $id)->firstOrFail();
    }

    /**
     * Rôles de chaque compte dans le Jardin courant : [user_id => [noms]].
     *
     * @param  list<int>  $userIds
     * @return array<int, list<string>>
     */
    public static function rolesDans(array $userIds): array
    {
        $roles = config('permission.table_names.roles');
        $pivot = config('permission.table_names.model_has_roles');
        $cleRole = config('permission.column_names.role_pivot_key') ?? 'role_id';
        $cleModele = config('permission.column_names.model_morph_key');

        $resultat = array_fill_keys($userIds, []);

        DB::table($pivot)
            ->join($roles, "{$roles}.id", '=', "{$pivot}.{$cleRole}")
            ->where("{$pivot}.structure_id", self::structureId())
            ->where("{$pivot}.model_type", (new User)->getMorphClass())
            ->whereIn("{$pivot}.{$cleModele}", $userIds)
            ->orderBy("{$roles}.name")
            ->get(["{$pivot}.{$cleModele} as user_id", "{$roles}.name"])
            ->each(function (object $ligne) use (&$resultat): void {
                $resultat[(int) $ligne->user_id][] = (string) $ligne->name;
            });

        return $resultat;
    }

    /**
     * Rôles que ce compte peut attribuer. Recopié de
     * App\Http\Controllers\CompteController::rolesAttribuables() (privée) :
     * seul l'administrateur du réseau peut attribuer « admin-reseau ».
     *
     * @return list<string>
     */
    public static function rolesAttribuables(User $acteur): array
    {
        $roles = array_keys(CompteController::LIBELLES_ROLES);

        if (! $acteur->can('gerer-structures')) {
            $roles = array_values(array_diff($roles, ['admin-reseau']));
        }

        return $roles;
    }

    /**
     * Moindre privilège : sans « gerer-structures », on ne touche pas à un
     * administrateur du réseau, ni à un compte qu'on partage avec un autre
     * Jardin (son nom et son état valent pour tous ses Jardins).
     */
    public static function refuserSiHorsDePortee(User $acteur, User $compte, bool $compteGlobal = false): void
    {
        if ($acteur->can('gerer-structures')) {
            return;
        }

        abort_if(
            $compte->nomsDeRoles()->contains('admin-reseau'),
            403,
            "Seul l'administrateur du réseau peut modifier un compte administrateur du réseau.",
        );

        abort_if(
            $compteGlobal && $compte->structureIds()->count() > 1,
            403,
            "Ce compte appartient aussi à un autre Jardin : seul l'administrateur du réseau peut modifier son nom ou le désactiver.",
        );
    }

    /** Sous-requête : identifiants des comptes ayant un rôle dans la structure. */
    private static function idsDuJardin(int $structureId): RequeteSql
    {
        return DB::table(config('permission.table_names.model_has_roles'))
            ->select(config('permission.column_names.model_morph_key'))
            ->where('structure_id', $structureId)
            ->where('model_type', (new User)->getMorphClass());
    }
}
