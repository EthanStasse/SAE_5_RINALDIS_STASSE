<?php

namespace App\Http\Controllers\Api\V1\Paniers;

use App\Api\Paniers\EtatPeriode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Paniers\EnregistrerPeriodeRequest;
use App\Http\Resources\Api\V1\PeriodeResource;
use App\Models\Composition;
use App\Models\Periode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Périodes du Jardin courant (module A). Lecture « voir-paniers », écriture
 * « gerer-paniers ». Une période validée ne se modifie ni ne se supprime (409).
 */
class PeriodeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Periode::class);

        // Même ordre que la liste du site.
        return PeriodeResource::collection(
            self::requete()->orderByDesc('debut')->orderByDesc('id')->get()
        );
    }

    public function show(Periode $periode): PeriodeResource
    {
        Gate::authorize('view', $periode);

        return new PeriodeResource(self::recharger($periode));
    }

    public function store(EnregistrerPeriodeRequest $request): JsonResponse
    {
        $periode = Periode::create($request->safe()->only(['type', 'debut', 'fin', 'tolerance_pourcent']));

        return (new PeriodeResource(self::recharger($periode)))->response()->setStatusCode(201);
    }

    /** Le refus d'une période validée (409) est fait par EnregistrerPeriodeRequest. */
    public function update(EnregistrerPeriodeRequest $request, Periode $periode): PeriodeResource
    {
        $periode->fill($request->safe()->only(['type', 'debut', 'fin', 'tolerance_pourcent']));
        $periode->save();

        return new PeriodeResource(self::recharger($periode));
    }

    /**
     * Supprime la période avec son stock et ses besoins. Refusé (409) si une
     * composition existe : validée, elle est figée ; brouillon, la base la protège.
     */
    public function destroy(Periode $periode): Response
    {
        Gate::authorize('delete', $periode);
        EtatPeriode::refuserSiValidee($periode);

        if (Composition::query()->where('periode_id', $periode->id)->exists()) {
            abort(409, 'Cette période a une composition enregistrée : elle ne peut pas être supprimée.');
        }

        $periode->delete();

        return response()->noContent();
    }

    /**
     * Périodes avec l'identifiant de leur composition validée (null sinon),
     * en une seule requête. La sous-requête passe aussi par le filtre par structure.
     *
     * @return Builder<Periode>
     */
    private static function requete(): Builder
    {
        return Periode::query()->select('periodes.*')->addSelect([
            'composition_validee_id' => Composition::query()
                ->select('id')
                ->whereColumn('periode_id', 'periodes.id')
                ->whereNotNull('valide_le')
                ->limit(1),
        ]);
    }

    private static function recharger(Periode $periode): Periode
    {
        return self::requete()->findOrFail($periode->id);
    }
}
