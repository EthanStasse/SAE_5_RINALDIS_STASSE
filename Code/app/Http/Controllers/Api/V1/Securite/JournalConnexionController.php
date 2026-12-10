<?php

namespace App\Http\Controllers\Api\V1\Securite;

use App\Api\Comptes\ComptesDuJardin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Securite\FiltrerJournalConnexionsRequest;
use App\Http\Resources\Api\V1\JournalConnexionResource;
use App\Models\JournalConnexion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Journal des connexions (EF-D-11), « voir-audit », en lecture seule : aucune
 * route d'écriture, un journal ne se modifie pas et ne s'efface pas.
 */
class JournalConnexionController extends Controller
{
    public function index(FiltrerJournalConnexionsRequest $request): AnonymousResourceCollection
    {
        /** @var User $acteur */
        $acteur = $request->user();

        $requete = self::lignesVisibles($acteur)
            ->when($request->validated('evenement'), fn ($q, $evenement) => $q->where('evenement', $evenement))
            ->when($request->validated('compte_id'), fn ($q, $id) => $q->where('user_id', (int) $id))
            ->when($request->validated('ip'), fn ($q, $ip) => $q->where('ip', $ip))
            ->when($request->debut(), fn ($q, $debut) => $q->where('created_at', '>=', $debut))
            ->when($request->fin(), fn ($q, $fin) => $q->where('created_at', '<=', $fin))
            ->latest('created_at')
            ->latest('id');

        $parPage = (int) ($request->validated('par_page') ?? FiltrerJournalConnexionsRequest::PAR_PAGE_DEFAUT);

        return JournalConnexionResource::collection($requete->paginate($parPage)->withQueryString());
    }

    public function show(Request $request, string $ligne): JournalConnexionResource
    {
        Gate::authorize('viewAny', JournalConnexion::class);
        abort_unless(ctype_digit($ligne), 404);

        /** @var User $acteur */
        $acteur = $request->user();

        return new JournalConnexionResource(self::lignesVisibles($acteur)->whereKey((int) $ligne)->firstOrFail());
    }

    /**
     * Portée recopiée de App\Http\Controllers\JournalConnexionController :
     * - administrateur d'un Jardin : les comptes de son Jardin seulement ;
     * - administrateur du réseau : tout, y compris les adresses inconnues.
     *
     * @return Builder<JournalConnexion>
     */
    private static function lignesVisibles(User $acteur): Builder
    {
        $requete = JournalConnexion::query()->with('user:id,name,email');

        if (! $acteur->can('gerer-structures')) {
            $requete->whereIn('user_id', ComptesDuJardin::requete()->select('users.id'));
        }

        return $requete;
    }
}
