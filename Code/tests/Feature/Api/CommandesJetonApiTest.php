<?php

/*
 * Commandes artisan api:jeton et api:revoquer-jeton.
 */

use App\Models\Structure;
use App\Models\User;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\AppelsApi;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);
    $this->jardin = Structure::factory()->create();
    $this->equipe = compteDans($this->jardin, 'equipe');
});

/** Lance la commande et renvoie [code de sortie, texte affiché]. */
function lancerCommandeJeton(string $commande, array $arguments): array
{
    $code = Artisan::call($commande, $arguments);

    return [$code, Artisan::output()];
}

describe('api:jeton', function () {
    it("crée un jeton, l'affiche une fois, et il fonctionne", function () {
        [$code, $sortie] = lancerCommandeJeton('api:jeton', ['email' => $this->equipe->email, '--nom' => 'tableur']);

        expect($code)->toBe(0)
            ->and($this->equipe->tokens()->pluck('name')->all())->toBe(['tableur']);

        preg_match('/^(\d+\|\S+)$/m', $sortie, $trouve);
        expect($trouve)->not->toBeEmpty();

        // Seule l'empreinte est en base, jamais le jeton en clair.
        expect(PersonalAccessToken::query()->where('token', explode('|', $trouve[1])[1])->exists())->toBeFalse();

        $this->appelApi('GET', '/moi', $trouve[1])->assertOk();
    });

    it("compare l'adresse en minuscules", function () {
        [$code] = lancerCommandeJeton('api:jeton', ['email' => strtoupper($this->equipe->email)]);

        expect($code)->toBe(0)->and($this->equipe->tokens()->value('name'))->toBe('api');
    });

    it('refuse une adresse inconnue', function () {
        [$code, $sortie] = lancerCommandeJeton('api:jeton', ['email' => 'personne@cocagne.test']);

        expect($code)->toBe(1)->and($sortie)->toContain('Aucun compte');
    });

    it('refuse un administrateur sans double authentification', function () {
        $admin = compteDans($this->jardin, 'admin-structure', doubleAuthentification: false);

        [$code, $sortie] = lancerCommandeJeton('api:jeton', ['email' => $admin->email]);

        expect($code)->toBe(1)
            ->and($sortie)->toContain('double authentification')
            ->and($admin->tokens()->count())->toBe(0);
    });

    it('accepte un administrateur avec double authentification', function () {
        $admin = compteDans($this->jardin, 'admin-structure');

        [$code] = lancerCommandeJeton('api:jeton', ['email' => $admin->email]);

        expect($code)->toBe(0)->and($admin->tokens()->count())->toBe(1);
    });

    it('refuse un compte désactivé ou sans Jardin', function () {
        $inactif = compteDans($this->jardin, 'equipe');
        $inactif->forceFill(['actif' => false])->save();
        $sansJardin = User::factory()->create();

        expect(lancerCommandeJeton('api:jeton', ['email' => $inactif->email])[0])->toBe(1)
            ->and(lancerCommandeJeton('api:jeton', ['email' => $sansJardin->email])[0])->toBe(1)
            ->and(PersonalAccessToken::query()->count())->toBe(0);
    });
});

describe('api:revoquer-jeton', function () {
    it('révoque le jeton nommé et garde les autres', function () {
        $tableur = $this->jetonPour($this->equipe, 'tableur');
        $script = $this->jetonPour($this->equipe, 'script');

        [$code] = lancerCommandeJeton('api:revoquer-jeton', ['email' => $this->equipe->email, '--nom' => 'tableur']);

        expect($code)->toBe(0);
        $this->appelApi('GET', '/moi', $tableur)->assertUnauthorized();
        $this->appelApi('GET', '/moi', $script)->assertOk();
    });

    it('révoque tous les jetons du compte sans --nom', function () {
        $this->jetonPour($this->equipe, 'tableur');
        $this->jetonPour($this->equipe, 'script');
        $autre = compteDans($this->jardin, 'insertion');
        $this->jetonPour($autre);

        [$code, $sortie] = lancerCommandeJeton('api:revoquer-jeton', ['email' => $this->equipe->email]);

        expect($code)->toBe(0)
            ->and($sortie)->toContain('2 jeton(s)')
            ->and($this->equipe->tokens()->count())->toBe(0)
            ->and($autre->tokens()->count())->toBe(1);
    });

    it("signale qu'il n'y a rien à révoquer", function () {
        expect(lancerCommandeJeton('api:revoquer-jeton', ['email' => $this->equipe->email])[0])->toBe(1)
            ->and(lancerCommandeJeton('api:revoquer-jeton', ['email' => 'personne@cocagne.test'])[0])->toBe(1);
    });
});
