<?php

namespace App\Http\Controllers\Api\V1\Structures;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Structures\EnregistrerStructureRequest;
use App\Http\Resources\Api\V1\StructureResource;
use App\Models\Alerte;
use App\Models\BesoinPanier;
use App\Models\Boitier;
use App\Models\Composition;
use App\Models\Legume;
use App\Models\LigneComposition;
use App\Models\LigneStock;
use App\Models\Mesure;
use App\Models\Periode;
use App\Models\Serre;
use App\Models\Seuil;
use App\Models\Structure;
use App\Models\TypePanier;
use App\Support\StructureCourante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Jardins du réseau (CDC §1), réservés à l'administrateur du réseau
 * (« gerer-structures »). La table des structures n'est pas filtrée : tous
 * les Jardins sont visibles, quel que soit X-Structure-Id.
 */
class StructureController extends Controller
{
    /** Modèles métier rattachés à une structure (trait AppartientAStructure). */
    private const DONNEES_METIER = [
        Serre::class, Boitier::class, Mesure::class, Seuil::class, Alerte::class,
        Legume::class, TypePanier::class, Periode::class, LigneStock::class,
        BesoinPanier::class, Composition::class, LigneComposition::class,
    ];

    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Structure::class);

        return StructureResource::collection(Structure::query()->orderBy('nom_commercial')->orderBy('id')->get());
    }

    public function show(Structure $structure): StructureResource
    {
        Gate::authorize('view', $structure);

        return new StructureResource($structure);
    }

    public function store(EnregistrerStructureRequest $request): JsonResponse
    {
        $structure = Structure::create($request->safe()->only(EnregistrerStructureRequest::CHAMPS));

        return (new StructureResource($structure->refresh()))->response()->setStatusCode(201);
    }

    public function update(EnregistrerStructureRequest $request, Structure $structure): StructureResource
    {
        $structure->fill($request->safe()->only(EnregistrerStructureRequest::CHAMPS));
        $structure->save();

        return new StructureResource($structure->refresh());
    }

    /**
     * Seul un Jardin vide se supprime : sans compte ni donnée métier (409 sinon).
     * Pour arrêter un Jardin qui a un historique, le passer en « actif: false ».
     */
    public function destroy(Structure $structure): Response
    {
        Gate::authorize('delete', $structure);

        if ($this->aDesComptesOuDesDonnees($structure)) {
            abort(409, "Le Jardin « {$structure->nom_commercial} » a des comptes ou des données : désactivez-le plutôt que de le supprimer.");
        }

        $structure->delete();

        return response()->noContent();
    }

    private function aDesComptesOuDesDonnees(Structure $structure): bool
    {
        $comptes = DB::table(config('permission.table_names.model_has_roles'))
            ->where('structure_id', $structure->id)
            ->exists();

        if ($comptes) {
            return true;
        }

        // Lecture hors du Jardin courant, réservée à l'administration du réseau
        // (voir README, StructureCourante::sansFiltre) ; on ne fait que compter.
        return app(StructureCourante::class)->sansFiltre(function () use ($structure): bool {
            foreach (self::DONNEES_METIER as $modele) {
                if ($modele::query()->where('structure_id', $structure->id)->exists()) {
                    return true;
                }
            }

            return false;
        });
    }
}
