<?php

namespace App\Http\Controllers\Api\V1\Paniers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Paniers\EnregistrerLegumeRequest;
use App\Http\Resources\Api\V1\LegumeResource;
use App\Models\Legume;
use App\Models\LigneComposition;
use App\Models\LigneStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Légumes du Jardin courant (module A), permission « gerer-paniers ».
 */
class LegumeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Legume::class);

        return LegumeResource::collection(Legume::query()->orderBy('nom')->get());
    }

    public function show(Legume $legume): LegumeResource
    {
        Gate::authorize('view', $legume);

        return new LegumeResource($legume);
    }

    public function store(EnregistrerLegumeRequest $request): JsonResponse
    {
        $legume = new Legume;
        $this->remplir($legume, $request);

        return (new LegumeResource($legume))->response()->setStatusCode(201);
    }

    public function update(EnregistrerLegumeRequest $request, Legume $legume): LegumeResource
    {
        $this->remplir($legume, $request);

        return new LegumeResource($legume);
    }

    /**
     * Même règle que le site : un légume présent dans le stock d'une période ne
     * se supprime pas (409). On vérifie aussi les compositions validées.
     */
    public function destroy(Legume $legume): Response
    {
        Gate::authorize('delete', $legume);

        if (LigneStock::where('legume_id', $legume->id)->exists()
            || LigneComposition::where('legume_id', $legume->id)->exists()) {
            abort(409, "Le légume « {$legume->nom} » est utilisé dans le stock d’une période et ne peut pas être supprimé.");
        }

        $legume->delete();

        return response()->noContent();
    }

    private function remplir(Legume $legume, EnregistrerLegumeRequest $request): void
    {
        $donnees = $request->validated();

        $legume->nom = $donnees['nom'];
        $legume->unite = $donnees['unite'];
        $legume->prix_unitaire = $donnees['prix_unitaire'];
        $legume->pas = $donnees['pas'];
        // structure_id est rempli par le trait AppartientAStructure à la création.
        $legume->save();
    }
}
