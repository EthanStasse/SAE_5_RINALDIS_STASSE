<?php

namespace App\Http\Controllers\Api\V1\Serres;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Serres\EnregistrerBoitierRequest;
use App\Http\Resources\Api\V1\BoitierResource;
use App\Models\Boitier;
use App\Models\Serre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Boîtiers capteurs d'une serre (EF-C-02). Les routes utilisent scopeBindings() :
 * un boîtier d'une autre serre, ou d'un autre Jardin, répond 404.
 *
 * Le jeton en clair n'est renvoyé qu'à la création et à la régénération.
 */
class BoitierController extends Controller
{
    public function index(Serre $serre): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Boitier::class);

        return BoitierResource::collection($serre->boitiers()->orderBy('nom')->get());
    }

    public function show(Serre $serre, Boitier $boitier): BoitierResource
    {
        Gate::authorize('view', $boitier);

        return new BoitierResource($boitier);
    }

    public function store(EnregistrerBoitierRequest $request, Serre $serre): JsonResponse
    {
        [$boitier, $jeton] = Boitier::creerPour($serre, (string) $request->validated('nom'));

        return (new BoitierResource($boitier))->avecJeton($jeton)->response()->setStatusCode(201);
    }

    /** Seul le nom se modifie : le jeton a ses propres actions. */
    public function update(EnregistrerBoitierRequest $request, Serre $serre, Boitier $boitier): BoitierResource
    {
        $boitier->nom = (string) $request->validated('nom');
        $boitier->save();

        return new BoitierResource($boitier);
    }

    /**
     * Un boîtier qui a envoyé des mesures ne se supprime pas (l'historique est
     * précieux) : il faut le révoquer (409). Ses alertes partent avec lui.
     */
    public function destroy(Serre $serre, Boitier $boitier): Response
    {
        Gate::authorize('delete', $boitier);

        if ($boitier->mesures()->exists()) {
            abort(409, "Le boîtier « {$boitier->nom} » a envoyé des mesures : révoquez-le plutôt que de le supprimer.");
        }

        $boitier->delete();

        return response()->noContent();
    }

    /** Nouveau jeton : l'ancien ne fonctionne plus, et un boîtier révoqué est réactivé. */
    public function regenererJeton(Serre $serre, Boitier $boitier): BoitierResource
    {
        Gate::authorize('regenererJeton', $boitier);

        $jeton = $boitier->genererJeton();

        return (new BoitierResource($boitier))->avecJeton($jeton);
    }

    /** Les envois du boîtier sont refusés (401) jusqu'à une régénération du jeton. */
    public function revoquer(Serre $serre, Boitier $boitier): BoitierResource
    {
        Gate::authorize('revoquer', $boitier);

        $boitier->revoquer();

        return new BoitierResource($boitier);
    }
}
