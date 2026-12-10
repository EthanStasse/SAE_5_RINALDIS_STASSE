<?php

namespace App\Http\Controllers\Api\V1\Serres;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Serres\FiltrerAlertesRequest;
use App\Http\Resources\Api\V1\AlerteResource;
use App\Models\Alerte;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Alertes des serres du Jardin courant (EF-C-11), en lecture seule. Elles sont
 * ouvertes et fermées par la surveillance automatique.
 */
class AlerteController extends Controller
{
    public function index(FiltrerAlertesRequest $request): AnonymousResourceCollection
    {
        $etat = $request->validated('etat');

        $requete = Alerte::query()
            ->when($etat === 'ouvertes', fn ($q) => $q->whereNull('fin_le'))
            ->when($etat === 'fermees', fn ($q) => $q->whereNotNull('fin_le'))
            ->when($request->validated('serre_id'), fn ($q, $id) => $q->where('serre_id', (int) $id))
            ->when($request->validated('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->validated('du'), fn ($q, $du) => $q->where('debut_le', '>=', Carbon::parse($du)->utc()))
            ->when($request->validated('au'), fn ($q, $au) => $q->where('debut_le', '<=', MesureSerreController::finDe($au)))
            ->orderByDesc('debut_le')
            ->orderByDesc('id');

        $parPage = (int) ($request->validated('par_page') ?? FiltrerAlertesRequest::PAR_PAGE_DEFAUT);

        return AlerteResource::collection($requete->paginate($parPage)->withQueryString());
    }

    public function show(Alerte $alerte): AlerteResource
    {
        Gate::authorize('view', $alerte);

        return new AlerteResource($alerte);
    }
}
