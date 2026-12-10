<?php

namespace App\Http\Controllers\Api\V1\Comptes;

use App\Api\Comptes\ComptesDuJardin;
use App\Api\Comptes\CreationCompte;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Comptes\CreerCompteRequest;
use App\Http\Requests\Api\V1\Comptes\ModifierCompteRequest;
use App\Http\Requests\Api\V1\Comptes\ModifierRolesCompteRequest;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Comptes du Jardin courant (EF-D-02), permission « gerer-comptes ».
 *
 * Un compte est unique par personne et peut avoir des rôles dans plusieurs
 * Jardins : ici, on ne voit et ne modifie que ses rôles dans le Jardin courant.
 * Un compte n'est jamais supprimé de la base (il peut avoir validé des
 * compositions) : DELETE le retire du Jardin, et le désactive s'il n'a plus
 * aucun Jardin.
 */
class CompteController extends Controller
{
    public const PAR_PAGE_DEFAUT = 50;

    public const PAR_PAGE_MAX = 200;

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $filtres = $request->validate([
            'par_page' => ['nullable', 'integer', 'min:1', 'max:'.self::PAR_PAGE_MAX],
        ], [
            'par_page.max' => 'Au plus '.self::PAR_PAGE_MAX.' comptes par page.',
        ]);

        $page = ComptesDuJardin::requete()
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($filtres['par_page'] ?? self::PAR_PAGE_DEFAUT))
            ->withQueryString();

        /** @var list<int> $ids */
        $ids = $page->getCollection()->map(fn (User $compte): int => $compte->id)->all();
        $roles = ComptesDuJardin::rolesDans($ids);

        return response()->json([
            'data' => $page->getCollection()->map(fn (User $compte): array => self::presenter($compte, $roles[$compte->id] ?? []))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function show(string $compte): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        return self::reponse(ComptesDuJardin::trouver($compte));
    }

    /**
     * Crée le compte avec un rôle dans ce Jardin et envoie le lien d'activation
     * (aucun mot de passe n'est choisi par l'administrateur).
     */
    public function store(CreerCompteRequest $request, CreationCompte $creation): JsonResponse
    {
        $donnees = $request->validated();

        $compte = $creation->creer($donnees['name'], $donnees['email'], $donnees['role'], ComptesDuJardin::structureId());

        return self::reponse($compte, 201);
    }

    /** Nom et état (actif) du compte ; règles vérifiées par ModifierCompteRequest. */
    public function update(ModifierCompteRequest $request, string $compte): JsonResponse
    {
        $modele = ComptesDuJardin::trouver($compte);
        $modele->forceFill($request->safe()->only(['name', 'actif']))->save();

        return self::reponse($modele);
    }

    /** Remplace les rôles du compte dans ce Jardin seulement. */
    public function roles(ModifierRolesCompteRequest $request, string $compte): JsonResponse
    {
        $modele = ComptesDuJardin::trouver($compte);

        /** @var list<string> $roles */
        $roles = $request->validated('roles');
        $modele->syncRoles($roles);

        return self::reponse($modele->unsetRelation('roles'));
    }

    /**
     * Retire le compte du Jardin courant (tous ses rôles ici). S'il n'a plus
     * aucun Jardin, il est désactivé et ses jetons d'API sont révoqués.
     */
    public function destroy(Request $request, string $compte): Response
    {
        Gate::authorize('viewAny', User::class);

        /** @var User $acteur */
        $acteur = $request->user();
        $modele = ComptesDuJardin::trouver($compte);

        abort_if($modele->is($acteur), 403, 'Vous ne pouvez pas vous retirer vous-même du Jardin.');
        ComptesDuJardin::refuserSiHorsDePortee($acteur, $modele);

        DB::transaction(function () use ($modele): void {
            $modele->syncRoles([]);

            if ($modele->structureIds()->isEmpty()) {
                $modele->forceFill(['actif' => false])->save();
                $modele->tokens()->delete();
            }
        });

        return response()->noContent();
    }

    private static function reponse(User $compte, int $statut = 200): JsonResponse
    {
        $roles = ComptesDuJardin::rolesDans([$compte->id]);

        return response()->json(['data' => self::presenter($compte, $roles[$compte->id] ?? [])], $statut);
    }

    /**
     * Jamais de mot de passe, de secret de double authentification ni de jeton.
     *
     * @param  list<string>  $roles  Rôles du compte dans le Jardin courant.
     * @return array<string, mixed>
     */
    private static function presenter(User $compte, array $roles): array
    {
        $derniereConnexion = $compte->getAttribute('derniere_connexion_at');

        return [
            'id' => $compte->id,
            'nom' => $compte->name,
            'email' => $compte->email,
            'actif' => (bool) $compte->actif,
            // Activé = la personne a choisi son mot de passe avec le lien reçu (EF-D-02).
            'active' => $compte->email_verified_at !== null,
            'double_authentification' => $compte->hasEnabledTwoFactorAuthentication(),
            'derniere_connexion_le' => $derniereConnexion instanceof DateTimeInterface
                ? $derniereConnexion->format(DateTimeInterface::ATOM)
                : null,
            'roles' => $roles,
        ];
    }
}
