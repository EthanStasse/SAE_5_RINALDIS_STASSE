<?php

namespace App\Http\Controllers\Api\V1\Paniers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Paniers\EnregistrerTypePanierRequest;
use App\Http\Resources\Api\V1\TypePanierResource;
use App\Models\BesoinPanier;
use App\Models\LigneComposition;
use App\Models\TypePanier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Types de paniers du Jardin courant (module A), permission « gerer-paniers ».
 */
class TypePanierController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', TypePanier::class);

        return TypePanierResource::collection(TypePanier::query()->orderBy('nom')->get());
    }

    public function show(TypePanier $type): TypePanierResource
    {
        Gate::authorize('view', $type);

        return new TypePanierResource($type);
    }

    public function store(EnregistrerTypePanierRequest $request): JsonResponse
    {
        $type = new TypePanier;
        $this->remplir($type, $request);

        return (new TypePanierResource($type))->response()->setStatusCode(201);
    }

    public function update(EnregistrerTypePanierRequest $request, TypePanier $type): TypePanierResource
    {
        $this->remplir($type, $request);

        return new TypePanierResource($type);
    }

    /**
     * Même règle que le site : un type présent dans les besoins d'une période ne
     * se supprime pas (409). On vérifie aussi les compositions validées.
     */
    public function destroy(TypePanier $type): Response
    {
        Gate::authorize('delete', $type);

        if (BesoinPanier::where('type_panier_id', $type->id)->exists()
            || LigneComposition::where('type_panier_id', $type->id)->exists()) {
            abort(409, "Le type de panier « {$type->nom} » est utilisé dans les besoins d’une période et ne peut pas être supprimé.");
        }

        $type->delete();

        return response()->noContent();
    }

    private function remplir(TypePanier $type, EnregistrerTypePanierRequest $request): void
    {
        $donnees = $request->validated();

        $type->nom = $donnees['nom'];
        $type->prix_cible = $donnees['prix_cible'];
        $type->save();
    }
}
