<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\StructureCourante;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Définit la structure courante d'une requête de l'API utilisateurs (/api/v1,
 * jeton Sanctum). Équivalent de DefinirStructureCourante pour le site, mais
 * sans session : le Jardin est choisi par l'en-tête « X-Structure-Id ».
 *
 * - sans en-tête : première structure du compte ;
 * - en-tête vers une structure où le compte n'a aucun rôle : 403.
 *
 * Reprend aussi les règles d'accès du site :
 * - compte désactivé : 401 (la connexion au site est refusée de la même façon) ;
 * - administrateur sans double authentification : 403 (EF-D-08, comme
 *   ExigerDoubleAuthentification sur le site).
 *
 * Doit s'exécuter APRÈS l'authentification et AVANT SubstituteBindings (voir
 * bootstrap/app.php) : une URL vers la donnée d'un autre Jardin répond 404.
 */
class DefinirStructureApi
{
    public const ENTETE = 'X-Structure-Id';

    public function __construct(private StructureCourante $courante) {}

    public function handle(Request $request, Closure $next): Response
    {
        // On part toujours de zéro : rien ne doit rester d'une requête précédente.
        $this->courante->oublier();
        setPermissionsTeamId(null);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(401, 'Jeton manquant ou invalide.');
        }

        if (! $user->actif) {
            abort(401, 'Ce compte est désactivé.');
        }

        if ($user->estAdministrateur() && ! $user->hasEnabledTwoFactorAuthentication()) {
            abort(403, 'Un compte administrateur doit activer la double authentification pour utiliser l\'API.');
        }

        $ids = $user->structureIds();

        if ($ids->isEmpty()) {
            abort(403, "Ce compte n'est rattaché à aucune structure.");
        }

        $id = $this->structureDemandee($request, $ids->all());

        $this->courante->definir($id);
        setPermissionsTeamId($id);
        // Les rôles et permissions déjà chargés appartiennent peut-être à un autre Jardin.
        $user->unsetRelation('roles')->unsetRelation('permissions');

        return $next($request);
    }

    /**
     * @param  list<int>  $ids  Structures où le compte a au moins un rôle.
     */
    private function structureDemandee(Request $request, array $ids): int
    {
        $entete = trim((string) $request->header(self::ENTETE, ''));

        if ($entete === '') {
            return $ids[0];
        }

        // Même réponse pour un identifiant mal formé ou une structure étrangère :
        // on ne dit pas si la structure existe.
        if (! ctype_digit($entete) || ! in_array((int) $entete, $ids, true)) {
            abort(403, "Ce compte n'a aucun rôle dans cette structure.");
        }

        return (int) $entete;
    }
}
