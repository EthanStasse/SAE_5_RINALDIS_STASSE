<?php

/*
 * API utilisateurs : authentification par jeton Sanctum, choix du Jardin par
 * X-Structure-Id, limitation de débit, et séparation stricte avec l'API des
 * boîtiers (les deux utilisent « Authorization: Bearer »).
 */

use App\Http\Middleware\AuthentifierBoitier;
use App\Http\Middleware\DefinirStructureApi;
use App\Models\Boitier;
use App\Models\Serre;
use App\Models\Structure;
use App\Models\User;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\AppelsApi;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create(['nom_commercial' => 'Jardin A']);
    $this->b = Structure::factory()->create(['nom_commercial' => 'Jardin B']);

    $this->equipe = compteDans($this->a, 'equipe');
    $this->jeton = $this->jetonPour($this->equipe);
});

describe('jeton', function () {
    it('refuse une requête sans jeton, en JSON', function () {
        $this->appelApi('GET', '/moi')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    });

    it('répond en JSON même sans en-tête Accept', function () {
        $this->get('/api/v1/moi')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json');
    });

    it('refuse un jeton inconnu', function () {
        $this->appelApi('GET', '/moi', 'jeton-invente')->assertUnauthorized();
        $this->appelApi('GET', '/moi', '1|'.Str::random(40))->assertUnauthorized();
    });

    it('accepte un jeton valide et décrit le compte', function () {
        $this->appelApi('GET', '/moi', $this->jeton)
            ->assertOk()
            ->assertJsonPath('id', $this->equipe->id)
            ->assertJsonPath('email', $this->equipe->email)
            ->assertJsonPath('structure_courante', $this->a->id)
            ->assertJsonPath('structures.0.id', $this->a->id)
            ->assertJsonPath('structures.0.nom', 'Jardin A')
            ->assertJsonPath('structures.0.roles', ['equipe'])
            ->assertJsonPath('permissions', ['gerer-paniers', 'gerer-seuils', 'voir-paniers', 'voir-serres']);
    });

    it('ne renvoie jamais le mot de passe ni le secret de double authentification', function () {
        $json = $this->appelApi('GET', '/moi', $this->jeton)->assertOk()->getContent();

        expect($json)->not->toContain('password')->not->toContain('two_factor');
    });

    it('refuse un jeton expiré (durée réglée dans config/sanctum.php)', function () {
        expect(config('sanctum.expiration'))->toBe(43200);

        $this->travel(43199)->minutes();
        $this->appelApi('GET', '/moi', $this->jeton)->assertOk();

        $this->travel(2)->minutes();
        $this->appelApi('GET', '/moi', $this->jeton)->assertUnauthorized();
    });

    it('révoque le jeton utilisé avec DELETE /moi/jeton', function () {
        $autre = $this->jetonPour($this->equipe, 'autre');

        $this->appelApi('DELETE', '/moi/jeton', $this->jeton)->assertNoContent();

        $this->appelApi('GET', '/moi', $this->jeton)->assertUnauthorized();
        // Les autres jetons du compte restent valides.
        $this->appelApi('GET', '/moi', $autre)->assertOk();
    });

    it("n'accepte pas une session ouverte sur le site (pas de mode stateful)", function () {
        $this->actingAs($this->equipe, 'web')
            ->getJson('/api/v1/moi')
            ->assertUnauthorized();
    });

    it('refuse un compte désactivé', function () {
        $this->equipe->forceFill(['actif' => false])->save();

        $this->appelApi('GET', '/moi', $this->jeton)
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Ce compte est désactivé.');
    });

    it('refuse un administrateur sans double authentification (EF-D-08)', function () {
        $admin = compteDans($this->a, 'admin-structure', doubleAuthentification: false);

        $this->appelApi('GET', '/moi', $this->jetonPour($admin))->assertForbidden();
    });

    it('accepte un administrateur avec double authentification', function () {
        $admin = compteDans($this->a, 'admin-structure');

        $this->appelApi('GET', '/moi', $this->jetonPour($admin))
            ->assertOk()
            ->assertJsonPath('structures.0.roles', ['admin-structure']);
    });
});

describe('structure courante (X-Structure-Id)', function () {
    beforeEach(function () {
        // Équipe dans le Jardin A, bénévole dans le Jardin B.
        $this->double = compteDans($this->a, 'equipe');
        setPermissionsTeamId($this->b->id);
        $this->double->assignRole('benevole');
        setPermissionsTeamId(null);
        $this->jetonDouble = $this->jetonPour($this->double);
    });

    it('prend la première structure du compte sans en-tête', function () {
        $this->appelApi('GET', '/moi', $this->jetonDouble)
            ->assertOk()
            ->assertJsonPath('structure_courante', $this->a->id)
            ->assertJsonCount(2, 'structures');
    });

    it("prend la structure demandée, avec les permissions qu'il y a", function () {
        $this->appelApi('GET', '/moi', $this->jetonDouble, structureId: $this->b->id)
            ->assertOk()
            ->assertJsonPath('structure_courante', $this->b->id)
            ->assertJsonPath('permissions', ['voir-serres']);

        $this->appelApi('GET', '/moi', $this->jetonDouble, structureId: $this->a->id)
            ->assertOk()
            ->assertJsonPath('permissions', ['gerer-paniers', 'gerer-seuils', 'voir-paniers', 'voir-serres']);
    });

    it("refuse une structure où le compte n'a aucun rôle", function () {
        $this->appelApi('GET', '/moi', $this->jeton, structureId: $this->b->id)
            ->assertForbidden()
            ->assertJsonPath('message', "Ce compte n'a aucun rôle dans cette structure.");
    });

    it('refuse un identifiant de structure mal formé ou inconnu', function (string $valeur) {
        $this->getJson('/api/v1/moi', [
            'Authorization' => 'Bearer '.$this->jeton,
            'X-Structure-Id' => $valeur,
        ])->assertForbidden();
    })->with(['abc', '-1', '1 OR 1=1', '999999']);

    it('refuse un compte rattaché à aucune structure', function () {
        $seul = User::factory()->create();

        $this->appelApi('GET', '/moi', $this->jetonPour($seul))
            ->assertForbidden()
            ->assertJsonPath('message', "Ce compte n'est rattaché à aucune structure.");
    });

    it('oublie la structure laissée par une requête précédente', function () {
        app(StructureCourante::class)->definir($this->b->id);

        $this->appelApi('GET', '/moi', $this->jeton)
            ->assertOk()
            ->assertJsonPath('structure_courante', $this->a->id);
    });
});

describe('séparation des jetons boîtiers et utilisateurs', function () {
    beforeEach(function () {
        [$this->boitier, $this->jetonBoitier] = app(StructureCourante::class)->sansFiltre(function () {
            $serre = Serre::factory()->create(['structure_id' => $this->a->id]);

            return Boitier::creerPour($serre, 'Boîtier nord');
        });
    });

    it('refuse un jeton de boîtier sur les routes utilisateurs', function () {
        $this->appelApi('GET', '/moi', $this->jetonBoitier)->assertUnauthorized();
        $this->appelApi('DELETE', '/moi/jeton', $this->jetonBoitier)->assertUnauthorized();
    });

    it("refuse un jeton d'utilisateur sur les routes des boîtiers", function () {
        $this->appelApi('GET', '/boitier', $this->jeton)
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Jeton de boîtier invalide ou révoqué.');

        $this->appelApi('POST', '/mesures', $this->jeton, [
            'uuid' => (string) Str::uuid(),
            'mesure_le' => now()->subMinute()->toIso8601String(),
            'temperature' => 20,
        ])->assertUnauthorized();
    });

    it('laisse chaque jeton fonctionner sur ses propres routes', function () {
        $this->appelApi('GET', '/boitier', $this->jetonBoitier)->assertOk()->assertJsonPath('id', $this->boitier->id);
        $this->appelApi('GET', '/moi', $this->jeton)->assertOk();
    });

    it("n'applique jamais auth:sanctum aux routes des boîtiers, ni AuthentifierBoitier aux autres", function () {
        $routesBoitier = ['api.v1.boitier', 'api.v1.mesures.store'];
        $routesApi = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/'));

        expect($routesApi->count())->toBeGreaterThan(count($routesBoitier));

        foreach ($routesApi as $route) {
            $middlewares = $route->gatherMiddleware();

            if (in_array($route->getName(), $routesBoitier, true)) {
                expect($middlewares)->toContain(AuthentifierBoitier::class)
                    ->not->toContain('auth:sanctum')
                    ->not->toContain(DefinirStructureApi::class);
            } else {
                expect($middlewares)->toContain('auth:sanctum')
                    ->toContain(DefinirStructureApi::class)
                    ->toContain('throttle:api-utilisateurs')
                    ->not->toContain(AuthentifierBoitier::class);
            }
        }
    });
});

describe('limite de débit « api-utilisateurs »', function () {
    it('accepte 120 requêtes par minute et par compte, puis répond 429', function () {
        for ($i = 0; $i < 120; $i++) {
            $this->appelApi('GET', '/moi', $this->jeton)->assertOk();
        }

        $this->appelApi('GET', '/moi', $this->jeton)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');

        // Le quota est propre à chaque compte.
        $autre = compteDans($this->a, 'insertion');
        $this->appelApi('GET', '/moi', $this->jetonPour($autre))->assertOk();
    });
});
