<?php

namespace App\Http\Controllers\Api\V1\Paniers;

use App\Api\Paniers\CalculComposition;
use App\Api\Paniers\EtatPeriode;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CompositionResource;
use App\Models\Composition;
use App\Models\Periode;
use App\Models\User;
use App\Paniers\ValiderComposition;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * Calcul, validation et historique des compositions (EF-A-13, US-A3).
 */
class CompositionController extends Controller
{
    public const PAR_PAGE_DEFAUT = 50;

    public const PAR_PAGE_MAX = 200;

    /**
     * POST /periodes/{periode}/calculer : propose une composition sans rien
     * enregistrer (comme le bouton « Calculer » du site). Échec du calcul :
     * 200 avec reussi = false et le message du site.
     */
    public function calculer(Periode $periode, CalculComposition $calcul): JsonResponse
    {
        Gate::authorize('calculer', $periode);
        EtatPeriode::refuserSiValidee($periode);

        return response()->json(['periode_id' => $periode->id] + $calcul->calculer($periode));
    }

    /**
     * POST /periodes/{periode}/valider : recalcule côté serveur avec
     * ValiderComposition (aucun résultat n'est accepté du client) et fige la
     * composition. 409 si déjà validée, 422 si le calcul échoue.
     */
    public function valider(Request $request, Periode $periode, ValiderComposition $validation): JsonResponse
    {
        Gate::authorize('valider', $periode);
        EtatPeriode::refuserSiValidee($periode);

        /** @var User $auteur */
        $auteur = $request->user();

        try {
            $composition = $validation->valider($periode, $auteur);
        } catch (UniqueConstraintViolationException) {
            // Deux validations simultanées : la seconde arrive ici.
            abort(409, EtatPeriode::MESSAGE_VALIDEE);
        } catch (RuntimeException $erreur) {
            // Seul l'échec du calcul (RuntimeException « nue ») devient un 422.
            if ($erreur::class !== RuntimeException::class) {
                throw $erreur;
            }

            abort(422, $erreur->getMessage());
        }

        return (new CompositionResource($composition->load(['periode', 'validePar', 'lignes.legume', 'lignes.typePanier'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /compositions : historique, les plus récentes validées d'abord.
     * Filtres : periode_id, par_page (1 à 200, 50 par défaut).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Composition::class);

        $filtres = $request->validate([
            'periode_id' => ['nullable', 'integer', 'min:1'],
            'par_page' => ['nullable', 'integer', 'min:1', 'max:'.self::PAR_PAGE_MAX],
        ], [
            'periode_id.integer' => 'La période doit être un identifiant numérique.',
            'par_page.max' => 'Au plus '.self::PAR_PAGE_MAX.' compositions par page.',
        ]);

        $compositions = Composition::query()
            ->with(['periode', 'validePar'])
            ->when($filtres['periode_id'] ?? null, fn ($q, $id) => $q->where('periode_id', (int) $id))
            ->orderByRaw('valide_le DESC NULLS LAST')
            ->orderByDesc('id')
            ->paginate((int) ($filtres['par_page'] ?? self::PAR_PAGE_DEFAUT))
            ->withQueryString();

        return CompositionResource::collection($compositions);
    }

    public function show(Composition $composition): CompositionResource
    {
        Gate::authorize('view', $composition);

        return new CompositionResource($composition->load(['periode', 'validePar', 'lignes.legume', 'lignes.typePanier']));
    }

    /**
     * Une composition ne se modifie jamais directement : elle résulte du calcul
     * fait à la validation. Validée, elle est figée (409).
     */
    public function update(Composition $composition): Response
    {
        Gate::authorize('update', $composition);

        abort(409, $composition->valide_le !== null
            ? 'Une composition validée ne peut pas être modifiée.'
            : 'Une composition ne se modifie pas : changez le stock ou les besoins de la période, puis validez-la.');
    }

    /** Une composition validée ne se supprime pas (409) ; un brouillon, si. */
    public function destroy(Composition $composition): Response
    {
        Gate::authorize('delete', $composition);

        // Le modèle refuse aussi (CompositionValideeException) : on répond 409 avant.
        if ($composition->valide_le !== null) {
            abort(409, 'Une composition validée ne peut pas être supprimée.');
        }

        $composition->delete();

        return response()->noContent();
    }
}
