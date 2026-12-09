<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Structure;
use App\Models\User;
use App\Support\StructureCourante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * API utilisateurs : « qui suis-je ? » et déconnexion du jeton utilisé.
 */
class MoiController extends Controller
{
    /**
     * GET /api/v1/moi : le compte, ses Jardins avec ses rôles dans chacun,
     * la structure courante de la requête et les permissions qu'il y a.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $courante = (int) app(StructureCourante::class)->id();

        $roles = config('permission.table_names.roles');
        $pivot = config('permission.table_names.model_has_roles');
        $cleRole = config('permission.column_names.role_pivot_key') ?? 'role_id';

        $rolesParStructure = DB::table($pivot)
            ->join($roles, "{$roles}.id", '=', "{$pivot}.{$cleRole}")
            ->where("{$pivot}.model_type", $user->getMorphClass())
            ->where("{$pivot}.".config('permission.column_names.model_morph_key'), $user->getKey())
            ->orderBy("{$roles}.name")
            ->get(["{$pivot}.structure_id", "{$roles}.name"])
            ->groupBy('structure_id');

        // La table des structures n'est pas filtrée par structure.
        $structures = Structure::query()
            ->whereIn('id', $user->structureIds())
            ->orderBy('id')
            ->get(['id', 'nom_commercial'])
            ->map(fn (Structure $structure): array => [
                'id' => $structure->id,
                'nom' => $structure->nom_commercial,
                'roles' => $rolesParStructure->get($structure->id, collect())->pluck('name')->values()->all(),
            ])
            ->all();

        return response()->json([
            'id' => $user->id,
            'nom' => $user->name,
            'email' => $user->email,
            'structure_courante' => $courante,
            'structures' => $structures,
            // Permissions du compte dans la structure courante (mode « teams »).
            'permissions' => $user->getAllPermissions()->pluck('name')->sort()->values()->all(),
        ]);
    }

    /**
     * DELETE /api/v1/moi/jeton : révoque le jeton qui a servi à cette requête.
     */
    public function revoquerJeton(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        // Sanctum n'accepte que des jetons ici (config/sanctum.php : guard vide) :
        // le jeton courant est toujours un PersonalAccessToken enregistré en base.
        $user->currentAccessToken()->delete();

        return response()->noContent();
    }
}
