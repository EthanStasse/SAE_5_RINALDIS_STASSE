<?php

namespace App\Http\Controllers\Api\V1\Serres;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Serres\FiltrerMesuresRequest;
use App\Http\Resources\Api\V1\MesureResource;
use App\Models\Mesure;
use App\Models\Serre;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Mesures d'une serre, en lecture paginée. Une mesure n'est jamais créée ni
 * modifiée ici : seuls les boîtiers en envoient (POST /api/v1/mesures, avec
 * leur propre jeton). Suppression réservée aux administrateurs.
 */
class MesureSerreController extends Controller
{
    public function index(FiltrerMesuresRequest $request, Serre $serre): AnonymousResourceCollection
    {
        $requete = $serre->mesures()
            ->when($request->validated('du'), fn ($q, $du) => $q->where('mesure_le', '>=', Carbon::parse($du)->utc()))
            ->when($request->validated('au'), fn ($q, $au) => $q->where('mesure_le', '<=', self::finDe($au)))
            ->when($request->validated('boitier_id'), fn ($q, $id) => $q->where('boitier_id', (int) $id))
            ->orderBy('mesure_le', $request->validated('ordre') ?? 'desc')
            ->orderBy('id', $request->validated('ordre') ?? 'desc');

        $parPage = (int) ($request->validated('par_page') ?? FiltrerMesuresRequest::PAR_PAGE_DEFAUT);

        return MesureResource::collection($requete->paginate($parPage)->withQueryString());
    }

    public function destroy(Serre $serre, Mesure $mesure): Response
    {
        Gate::authorize('delete', $mesure);

        $mesure->delete();

        return response()->noContent();
    }

    /** En UTC, comme en base : « au=2026-12-01 » couvre toute la journée ; une date avec heure garde son heure. */
    public static function finDe(string $au): Carbon
    {
        $date = Carbon::parse($au)->utc();

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $au) === 1 ? $date->endOfDay() : $date;
    }
}
