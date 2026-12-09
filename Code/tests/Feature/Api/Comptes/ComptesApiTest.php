<?php

/*
 * API utilisateurs : comptes du Jardin courant (EF-D-02), « gerer-comptes ».
 * Un compte d'un autre Jardin n'existe pas pour l'API (404) ; on ne modifie
 * que ses rôles dans le Jardin courant.
 */

use App\Models\Structure;
use App\Models\User;
use App\Notifications\ActivationCompte;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Tests\Support\AppelsApi;

uses(AppelsApi::class);

/** Donne en plus à ce compte un rôle dans un autre Jardin. */
function ajouterRoleApiDans(User $compte, Structure $structure, string $role): void
{
    setPermissionsTeamId($structure->id);
    $compte->unsetRelation('roles')->assignRole($role);
    setPermissionsTeamId(null);
    $compte->unsetRelation('roles');
}

/** @return list<string> */
function rolesApiDans(User $compte, Structure $structure): array
{
    setPermissionsTeamId($structure->id);
    $roles = $compte->fresh()->getRoleNames()->sort()->values()->all();
    setPermissionsTeamId(null);

    return $roles;
}

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create(['nom_commercial' => 'Jardin A']);
    $this->b = Structure::factory()->create(['nom_commercial' => 'Jardin B']);

    $this->compteAdmin = compteDans($this->a, 'admin-structure');
    $this->admin = $this->jetonPour($this->compteAdmin);
    $this->compteReseau = compteDans($this->a, 'admin-reseau');
    $this->reseau = $this->jetonPour($this->compteReseau);
    $this->equipe = $this->jetonPour(compteDans($this->a, 'equipe'));

    $this->membre = compteDans($this->a, 'benevole');
    $this->seulB = compteDans($this->b, 'benevole');
    $this->partage = compteDans($this->a, 'insertion');
    ajouterRoleApiDans($this->partage, $this->b, 'equipe');
});

it('refuse toutes les routes sans jeton', function (string $methode, string $uri) {
    $this->appelApi($methode, $uri)->assertUnauthorized();
})->with([
    ['GET', '/comptes'],
    ['POST', '/comptes'],
    ['GET', '/comptes/1'],
    ['PATCH', '/comptes/1'],
    ['PUT', '/comptes/1/roles'],
    ['DELETE', '/comptes/1'],
]);

it('refuse toutes les routes sans la permission gerer-comptes', function (string $methode, string $uri) {
    $uri = str_replace('{membre}', (string) $this->membre->id, $uri);

    $this->appelApi($methode, $uri, $this->equipe, [
        'name' => 'X', 'email' => 'x@cocagne.test', 'role' => 'benevole', 'roles' => ['benevole'],
    ])->assertForbidden();
})->with([
    ['GET', '/comptes'],
    ['POST', '/comptes'],
    ['GET', '/comptes/{membre}'],
    ['PATCH', '/comptes/{membre}'],
    ['PUT', '/comptes/{membre}/roles'],
    ['DELETE', '/comptes/{membre}'],
]);

it("répond 404 pour un compte qui n'a aucun rôle dans le Jardin", function (string $methode, string $suffixe, array $donnees) {
    $this->appelApi($methode, "/comptes/{$this->seulB->id}{$suffixe}", $this->admin, $donnees)->assertNotFound();
    $this->appelApi($methode, "/comptes/999999{$suffixe}", $this->admin, $donnees)->assertNotFound();
    $this->appelApi($methode, "/comptes/abc{$suffixe}", $this->admin, $donnees)->assertNotFound();
})->with([
    ['GET', '', []],
    ['PATCH', '', ['name' => 'Piraté']],
    ['PUT', '/roles', ['roles' => ['equipe']]],
    ['DELETE', '', []],
]);

describe('lecture', function () {
    it('liste les comptes du Jardin seulement, avec leurs rôles ici', function () {
        $reponse = $this->appelApi('GET', '/comptes', $this->admin)
            ->assertOk()
            ->assertJsonPath('meta.total', 5)
            ->assertJsonCount(5, 'data')
            ->assertJsonMissing(['email' => $this->seulB->email]);

        $partage = collect($reponse->json('data'))->firstWhere('id', $this->partage->id);
        expect($partage['roles'])->toBe(['insertion']);
    });

    it('ne renvoie jamais de mot de passe, de secret ou de jeton', function () {
        $this->appelApi('GET', "/comptes/{$this->membre->id}", $this->admin)
            ->assertOk()
            ->assertJsonPath('data.id', $this->membre->id)
            ->assertJsonPath('data.email', $this->membre->email)
            ->assertJsonPath('data.actif', true)
            ->assertJsonPath('data.roles', ['benevole'])
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.two_factor_secret')
            ->assertJsonMissingPath('data.remember_token');
    });

    it('pagine la liste', function () {
        $this->appelApi('GET', '/comptes?par_page=2&page=2', $this->admin)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.per_page', 2);

        $this->appelApi('GET', '/comptes?par_page=500', $this->admin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('par_page');
    });
});

describe('création', function () {
    beforeEach(fn () => Notification::fake());

    it("crée le compte dans le Jardin courant et envoie le lien d'activation", function () {
        $this->appelApi('POST', '/comptes', $this->admin, [
            'name' => 'Camille Martin',
            'email' => 'Camille@Cocagne.test',
            'role' => 'adherent',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nom', 'Camille Martin')
            ->assertJsonPath('data.email', 'camille@cocagne.test')
            ->assertJsonPath('data.actif', true)
            ->assertJsonPath('data.active', false)
            ->assertJsonPath('data.roles', ['adherent']);

        $compte = User::query()->where('email', 'camille@cocagne.test')->sole();
        expect(rolesApiDans($compte, $this->a))->toBe(['adherent'])
            ->and(rolesApiDans($compte, $this->b))->toBe([])
            ->and($compte->email_verified_at)->toBeNull();

        Notification::assertSentTo($compte, ActivationCompte::class, function (ActivationCompte $notification) use ($compte) {
            $texte = implode(' ', $notification->toMail($compte)->introLines);

            return str_contains($texte, 'Jardin A');
        });
    });

    it('refuse des données invalides', function (array $donnees, string $champ) {
        $this->appelApi('POST', '/comptes', $this->admin, $donnees)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);

        Notification::assertNothingSent();
    })->with([
        'nom manquant' => [['email' => 'n@cocagne.test', 'role' => 'equipe'], 'name'],
        'adresse invalide' => [['name' => 'N', 'email' => 'pas-une-adresse', 'role' => 'equipe'], 'email'],
        'rôle inconnu' => [['name' => 'N', 'email' => 'n@cocagne.test', 'role' => 'jardinier-chef'], 'role'],
        'rôle manquant' => [['name' => 'N', 'email' => 'n@cocagne.test'], 'role'],
    ]);

    it('refuse une adresse qui a déjà un compte, quelle que soit la casse', function () {
        $this->appelApi('POST', '/comptes', $this->admin, [
            'name' => 'Doublon', 'email' => strtoupper($this->seulB->email), 'role' => 'equipe',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    });

    it("réserve le rôle admin-reseau à l'administrateur du réseau", function () {
        $donnees = ['name' => 'Nouvel admin', 'email' => 'admin2@cocagne.test', 'role' => 'admin-reseau'];

        $this->appelApi('POST', '/comptes', $this->admin, $donnees)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->appelApi('POST', '/comptes', $this->reseau, $donnees)
            ->assertCreated()
            ->assertJsonPath('data.roles', ['admin-reseau']);
    });
});

describe('modification', function () {
    it("change le nom et l'état d'un compte du Jardin", function () {
        $this->appelApi('PATCH', "/comptes/{$this->membre->id}", $this->admin, ['name' => 'Dominique', 'actif' => false])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Dominique')
            ->assertJsonPath('data.actif', false);

        expect($this->membre->fresh())->name->toBe('Dominique')->actif->toBeFalse();
    });

    it("ne change pas l'adresse e-mail", function () {
        $avant = $this->membre->email;

        $this->appelApi('PATCH', "/comptes/{$this->membre->id}", $this->admin, ['email' => 'autre@cocagne.test'])
            ->assertOk();

        expect($this->membre->fresh()->email)->toBe($avant);
    });

    it('refuse des données invalides', function (array $donnees, string $champ) {
        $this->appelApi('PATCH', "/comptes/{$this->membre->id}", $this->admin, $donnees)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);
    })->with([
        'nom vide' => [['name' => ''], 'name'],
        'nom trop long' => [['name' => str_repeat('a', 256)], 'name'],
        'actif invalide' => [['actif' => 'peut-être'], 'actif'],
    ]);

    it('laisse changer son propre nom mais pas se désactiver', function () {
        $this->appelApi('PATCH', "/comptes/{$this->compteAdmin->id}", $this->admin, ['name' => 'Moi'])->assertOk();

        $this->appelApi('PATCH', "/comptes/{$this->compteAdmin->id}", $this->admin, ['actif' => false])
            ->assertForbidden()
            ->assertJsonPath('message', 'Vous ne pouvez pas désactiver votre propre compte.');

        expect($this->compteAdmin->fresh()->actif)->toBeTrue();
    });

    it('refuse à un administrateur du Jardin de modifier un administrateur du réseau', function () {
        $this->appelApi('PATCH', "/comptes/{$this->compteReseau->id}", $this->admin, ['actif' => false])->assertForbidden();

        expect($this->compteReseau->fresh()->actif)->toBeTrue();
    });

    it("réserve à l'administrateur du réseau un compte partagé avec un autre Jardin", function () {
        $this->appelApi('PATCH', "/comptes/{$this->partage->id}", $this->admin, ['actif' => false])->assertForbidden();
        expect($this->partage->fresh()->actif)->toBeTrue();

        $this->appelApi('PATCH', "/comptes/{$this->partage->id}", $this->reseau, ['actif' => false])->assertOk();
        expect($this->partage->fresh()->actif)->toBeFalse();
    });
});

describe('rôles', function () {
    it('remplace les rôles du compte dans ce Jardin seulement', function () {
        $this->appelApi('PUT', "/comptes/{$this->membre->id}/roles", $this->admin, ['roles' => ['equipe', 'adherent']])
            ->assertOk()
            ->assertJsonPath('data.roles', ['adherent', 'equipe']);

        expect(rolesApiDans($this->membre, $this->a))->toBe(['adherent', 'equipe']);
    });

    it("ne touche pas aux rôles qu'il a dans un autre Jardin", function () {
        $this->appelApi('PUT', "/comptes/{$this->partage->id}/roles", $this->admin, ['roles' => ['benevole']])
            ->assertOk()
            ->assertJsonPath('data.roles', ['benevole']);

        expect(rolesApiDans($this->partage, $this->a))->toBe(['benevole'])
            ->and(rolesApiDans($this->partage, $this->b))->toBe(['equipe']);
    });

    it('refuse des rôles invalides', function (array $donnees, string $champ) {
        $this->appelApi('PUT', "/comptes/{$this->membre->id}/roles", $this->admin, $donnees)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);

        expect(rolesApiDans($this->membre, $this->a))->toBe(['benevole']);
    })->with([
        'aucun rôle' => [['roles' => []], 'roles'],
        'champ manquant' => [[], 'roles'],
        'rôle inconnu' => [['roles' => ['jardinier-chef']], 'roles.0'],
        'rôle en double' => [['roles' => ['equipe', 'equipe']], 'roles.0'],
        'admin-reseau' => [['roles' => ['admin-reseau']], 'roles.0'],
    ]);

    it('refuse de modifier ses propres rôles', function () {
        $this->appelApi('PUT', "/comptes/{$this->compteAdmin->id}/roles", $this->admin, ['roles' => ['adherent']])
            ->assertForbidden();

        expect(rolesApiDans($this->compteAdmin, $this->a))->toBe(['admin-structure']);
    });

    it('refuse à un administrateur du Jardin de rétrograder un administrateur du réseau', function () {
        $this->appelApi('PUT', "/comptes/{$this->compteReseau->id}/roles", $this->admin, ['roles' => ['adherent']])
            ->assertForbidden();

        expect(rolesApiDans($this->compteReseau, $this->a))->toBe(['admin-reseau']);
    });

    it("laisse l'administrateur du réseau attribuer admin-reseau", function () {
        $this->appelApi('PUT', "/comptes/{$this->membre->id}/roles", $this->reseau, ['roles' => ['admin-reseau']])
            ->assertOk()
            ->assertJsonPath('data.roles', ['admin-reseau']);
    });
});

describe('retrait du Jardin', function () {
    it("retire le compte et, s'il n'a plus de Jardin, le désactive et révoque ses jetons", function () {
        $jeton = $this->jetonPour($this->membre);

        $this->appelApi('DELETE', "/comptes/{$this->membre->id}", $this->admin)->assertNoContent();

        $compte = $this->membre->fresh();
        expect($compte)->not->toBeNull()
            ->and($compte->actif)->toBeFalse()
            ->and($compte->tokens()->count())->toBe(0)
            ->and(rolesApiDans($compte, $this->a))->toBe([]);

        $this->appelApi('GET', "/comptes/{$this->membre->id}", $this->admin)->assertNotFound();
        $this->appelApi('GET', '/moi', $jeton)->assertUnauthorized();
    });

    it('garde actif un compte qui a encore un autre Jardin, avec ses rôles là-bas', function () {
        $this->jetonPour($this->partage);

        $this->appelApi('DELETE', "/comptes/{$this->partage->id}", $this->admin)->assertNoContent();

        $compte = $this->partage->fresh();
        expect($compte->actif)->toBeTrue()
            ->and($compte->tokens()->count())->toBe(1)
            ->and(rolesApiDans($compte, $this->a))->toBe([])
            ->and(rolesApiDans($compte, $this->b))->toBe(['equipe']);
    });

    it('refuse de se retirer soi-même', function () {
        $this->appelApi('DELETE', "/comptes/{$this->compteAdmin->id}", $this->admin)->assertForbidden();

        expect(rolesApiDans($this->compteAdmin, $this->a))->toBe(['admin-structure']);
    });

    it('refuse à un administrateur du Jardin de retirer un administrateur du réseau', function () {
        $this->appelApi('DELETE', "/comptes/{$this->compteReseau->id}", $this->admin)->assertForbidden();

        expect(rolesApiDans($this->compteReseau, $this->a))->toBe(['admin-reseau']);
    });
});
