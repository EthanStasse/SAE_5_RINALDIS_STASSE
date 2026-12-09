<?php

namespace App\Http\Controllers\Api\V1\Paniers;

use App\Api\Paniers\EnregistreurStockBesoins;
use App\Api\Paniers\EtatPeriode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Paniers\EnregistrerBesoinsRequest;
use App\Http\Requests\Api\V1\Paniers\EnregistrerStockRequest;
use App\Models\BesoinPanier;
use App\Models\Legume;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\TypePanier;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Stock et besoins d'une période. Lecture « voir-paniers », écriture
 * « gerer-paniers » ; une période validée ne change plus (409, vérifié par
 * les FormRequest).
 *
 * La lecture donne TOUS les légumes (ou types) du Jardin, comme l'écran du
 * site : quantite (ou nombre_paniers) vaut null si rien n'est saisi.
 */
class StockBesoinsController extends Controller
{
    public function __construct(private EnregistreurStockBesoins $enregistreur) {}

    public function stock(Periode $periode): JsonResponse
    {
        Gate::authorize('view', $periode);

        $lignes = LigneStock::query()->where('periode_id', $periode->id)->get()->keyBy('legume_id');

        $donnees = Legume::query()->orderBy('nom')->get()->map(fn (Legume $legume): array => [
            'legume_id' => $legume->id,
            'nom' => $legume->nom,
            'unite' => $legume->unite,
            'prix_unitaire' => (string) $legume->prix_unitaire,
            'pas' => (string) $legume->pas,
            'quantite' => $lignes->has($legume->id) ? (string) $lignes->get($legume->id)?->quantite : null,
        ])->values()->all();

        return response()->json([
            'periode_id' => $periode->id,
            'est_validee' => EtatPeriode::estValidee($periode),
            'data' => $donnees,
        ]);
    }

    public function enregistrerStock(EnregistrerStockRequest $request, Periode $periode): JsonResponse
    {
        /** @var list<array{legume_id: int|string, quantite?: mixed}> $lignes */
        $lignes = $request->validated('stock');
        $this->enregistreur->enregistrerStock($periode, $lignes);

        return $this->stock($periode);
    }

    public function besoins(Periode $periode): JsonResponse
    {
        Gate::authorize('view', $periode);

        $besoins = BesoinPanier::query()->where('periode_id', $periode->id)->get()->keyBy('type_panier_id');

        $donnees = TypePanier::query()->orderBy('nom')->get()->map(fn (TypePanier $type): array => [
            'type_panier_id' => $type->id,
            'nom' => $type->nom,
            'prix_cible' => (string) $type->prix_cible,
            'nombre_paniers' => $besoins->get($type->id)?->nombre_paniers,
        ])->values()->all();

        return response()->json([
            'periode_id' => $periode->id,
            'est_validee' => EtatPeriode::estValidee($periode),
            'data' => $donnees,
        ]);
    }

    public function enregistrerBesoins(EnregistrerBesoinsRequest $request, Periode $periode): JsonResponse
    {
        /** @var list<array{type_panier_id: int|string, nombre_paniers?: mixed}> $besoins */
        $besoins = $request->validated('besoins');
        $this->enregistreur->enregistrerBesoins($periode, $besoins);

        return $this->besoins($periode);
    }
}
