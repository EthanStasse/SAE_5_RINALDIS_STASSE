<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Outils des tests de l'API utilisateurs (/api/v1, jeton Sanctum).
 * À ajouter dans un fichier de test avec : uses(AppelsApi::class);
 */
trait AppelsApi
{
    /** Crée un vrai jeton Sanctum pour ce compte et le renvoie en clair. */
    protected function jetonPour(User $user, string $nom = 'test'): string
    {
        return $user->createToken($nom)->plainTextToken;
    }

    /**
     * Appelle /api/v1{$uri}. Les en-têtes ne restent pas d'un appel à l'autre,
     * et les guards sont oubliés : chaque appel s'authentifie comme une
     * nouvelle requête (sinon le compte du premier appel resterait en mémoire).
     *
     * @param  array<string, mixed>  $donnees
     * @return TestResponse<Response>
     */
    protected function appelApi(
        string $methode,
        string $uri,
        ?string $jeton = null,
        array $donnees = [],
        ?int $structureId = null,
    ): TestResponse {
        $this->app['auth']->forgetGuards();

        $entetes = ['Accept' => 'application/json'];

        if ($jeton !== null) {
            $entetes['Authorization'] = 'Bearer '.$jeton;
        }

        if ($structureId !== null) {
            $entetes['X-Structure-Id'] = (string) $structureId;
        }

        return $this->json($methode, '/api/v1'.$uri, $donnees, $entetes);
    }
}
