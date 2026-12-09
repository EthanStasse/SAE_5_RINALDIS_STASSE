<?php

namespace App\Http\Controllers\Api\V1\Serres;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Serres\EnregistrerSerreRequest;
use App\Http\Resources\Api\V1\SerreResource;
use App\Models\Serre;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Serres du Jardin courant (EF-C-01). Toutes les recherches passent par le
 * filtre par structure : une serre d'un autre Jardin répond 404.
 */
class SerreController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Serre::class);

        return SerreResource::collection(
            Serre::query()->withCount(self::compteurs())->orderBy('nom')->get()
        );
    }

    public function show(Serre $serre): SerreResource
    {
        Gate::authorize('view', $serre);

        return new SerreResource($serre->loadCount(self::compteurs()));
    }

    public function store(EnregistrerSerreRequest $request): JsonResponse
    {
        $serre = new Serre;
        $serre->nom = (string) $request->validated('nom');
        $serre->emplacement = $request->validated('emplacement');
        // structure_id est rempli par le trait AppartientAStructure.
        $serre->save();

        return (new SerreResource($serre->loadCount(self::compteurs())))->response()->setStatusCode(201);
    }

    public function update(EnregistrerSerreRequest $request, Serre $serre): SerreResource
    {
        $serre->fill($request->safe()->only(['nom', 'emplacement']));
        $serre->save();

        return new SerreResource($serre->loadCount(self::compteurs()));
    }

    /**
     * Même règle que le site : l'historique des mesures est précieux, on ne
     * supprime pas une serre équipée de boîtiers (409).
     */
    public function destroy(Serre $serre): Response
    {
        Gate::authorize('delete', $serre);

        if ($serre->boitiers()->exists()) {
            abort(409, "La serre « {$serre->nom} » a des boîtiers : révoquez-les plutôt que de supprimer la serre.");
        }

        $serre->delete();

        return response()->noContent();
    }

    /**
     * Nombre de boîtiers et d'alertes en cours, comme la liste des serres du site.
     *
     * @return array<int|string, mixed>
     */
    private static function compteurs(): array
    {
        return [
            'boitiers',
            'alertes as alertes_ouvertes_count' => fn (Builder $requete) => $requete->whereNull('fin_le'),
        ];
    }
}
