<?php

/*
 * API utilisateurs : CRUD des légumes et des types de paniers (module A),
 * permission « gerer-paniers » comme les pages du site.
 */

use App\Models\Legume;
use App\Models\Structure;
use App\Models\TypePanier;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Tests\Support\AppelsApi;
use Tests\Support\DonneesPaniers;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create();
    $this->b = Structure::factory()->create();

    $this->carottes = DonneesPaniers::legume($this->a, 'Carottes');
    $this->poireaux = DonneesPaniers::legume($this->a, 'Poireaux', '3.00');
    $this->legumeB = DonneesPaniers::legume($this->b, 'Courges de B');
    $this->simple = DonneesPaniers::type($this->a, 'Panier simple');
    $this->familial = DonneesPaniers::type($this->a, 'Panier familial', '23.70');
    $this->typeB = DonneesPaniers::type($this->b, 'Panier de B');

    $this->equipe = $this->jetonPour(compteDans($this->a, 'equipe'));
    $this->insertion = $this->jetonPour(compteDans($this->a, 'insertion'));

    $this->existe = fn (string $classe, int $id): bool => app(StructureCourante::class)
        ->sansFiltre(fn () => $classe::query()->whereKey($id)->exists());
});

describe('légumes', function () {
    it('refuse sans jeton', function (string $methode, string $uri) {
        $this->appelApi($methode, $uri)->assertUnauthorized();
    })->with([['GET', '/legumes'], ['POST', '/legumes'], ['GET', '/legumes/1'], ['PUT', '/legumes/1'], ['DELETE', '/legumes/1']]);

    it('refuse tout sans gerer-paniers', function (string $methode, string $uri) {
        $this->appelApi($methode, str_replace('{id}', (string) $this->carottes->id, $uri), $this->insertion, [
            'nom' => 'X', 'unite' => 'kg', 'prix_unitaire' => '1', 'pas' => '1',
        ])->assertForbidden();
    })->with([['GET', '/legumes'], ['POST', '/legumes'], ['GET', '/legumes/{id}'], ['PUT', '/legumes/{id}'], ['DELETE', '/legumes/{id}']]);

    it('liste les légumes du Jardin par nom, avec des montants exacts', function () {
        $this->appelApi('GET', '/legumes', $this->equipe)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nom', 'Carottes')
            ->assertJsonPath('data.0.prix_unitaire', '1.80')
            ->assertJsonPath('data.0.pas', '0.100')
            ->assertJsonPath('data.1.nom', 'Poireaux');
    });

    it('crée un légume, avec la virgule décimale acceptée comme sur le site', function () {
        $id = $this->appelApi('POST', '/legumes', $this->equipe, [
            'nom' => ' Navets ', 'unite' => 'botte', 'prix_unitaire' => '2,5', 'pas' => '1',
        ])->assertCreated()
            ->assertJsonPath('data.nom', 'Navets')
            ->assertJsonPath('data.prix_unitaire', '2.50')
            ->assertJsonPath('data.pas', '1.000')
            ->json('data.id');

        expect(app(StructureCourante::class)->sansFiltre(fn () => Legume::find($id)->structure_id))->toBe($this->a->id);
    });

    it('refuse une donnée invalide', function (array $donnees, string $champ) {
        $this->appelApi('POST', '/legumes', $this->equipe, $donnees + [
            'nom' => 'Navets', 'unite' => 'kg', 'prix_unitaire' => '2.50', 'pas' => '0.5',
        ])->assertUnprocessable()->assertJsonValidationErrors($champ);
    })->with([
        'nom déjà pris' => [['nom' => 'Carottes'], 'nom'],
        'nom vide' => [['nom' => ''], 'nom'],
        'prix nul' => [['prix_unitaire' => '0'], 'prix_unitaire'],
        'prix à trois décimales' => [['prix_unitaire' => '1.234'], 'prix_unitaire'],
        'pas négatif' => [['pas' => '-1'], 'pas'],
        'unité trop longue' => [['unite' => str_repeat('k', 21)], 'unite'],
    ]);

    it("accepte le nom d'un légume d'un autre Jardin", function () {
        $this->appelApi('POST', '/legumes', $this->equipe, [
            'nom' => 'Courges de B', 'unite' => 'kg', 'prix_unitaire' => '2', 'pas' => '1',
        ])->assertCreated();
    });

    it('modifie un légume (PUT et PATCH)', function () {
        $url = "/legumes/{$this->carottes->id}";

        $this->appelApi('PUT', $url, $this->equipe, [
            'nom' => 'Carottes', 'unite' => 'kg', 'prix_unitaire' => '2.10', 'pas' => '0.250',
        ])->assertOk()->assertJsonPath('data.prix_unitaire', '2.10');

        $this->appelApi('PATCH', $url, $this->equipe, ['nom' => 'Carottes nouvelles'])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Carottes nouvelles')
            ->assertJsonPath('data.prix_unitaire', '2.10')
            ->assertJsonPath('data.pas', '0.250');
    });

    it("répond 404 pour un légume d'un autre Jardin", function (string $methode) {
        $this->appelApi($methode, "/legumes/{$this->legumeB->id}", $this->equipe, ['nom' => 'Volé'])->assertNotFound();

        expect(($this->existe)(Legume::class, $this->legumeB->id))->toBeTrue();
    })->with(['GET', 'PATCH', 'DELETE']);

    it('supprime un légume inutilisé', function () {
        $this->appelApi('DELETE', "/legumes/{$this->carottes->id}", $this->equipe)->assertNoContent();

        expect(($this->existe)(Legume::class, $this->carottes->id))->toBeFalse();
    });

    it('refuse de supprimer un légume présent dans un stock (409, comme le site)', function () {
        DonneesPaniers::stock(DonneesPaniers::periode($this->a), $this->carottes, '0');

        $this->appelApi('DELETE', "/legumes/{$this->carottes->id}", $this->equipe)
            ->assertConflict()
            ->assertJsonPath('message', 'Le légume « Carottes » est utilisé dans le stock d’une période et ne peut pas être supprimé.');

        expect(($this->existe)(Legume::class, $this->carottes->id))->toBeTrue();
    });
});

describe('types de paniers', function () {
    it('refuse sans jeton', function (string $methode, string $uri) {
        $this->appelApi($methode, $uri)->assertUnauthorized();
    })->with([['GET', '/types-paniers'], ['POST', '/types-paniers'], ['GET', '/types-paniers/1'], ['PUT', '/types-paniers/1'], ['DELETE', '/types-paniers/1']]);

    it('refuse tout sans gerer-paniers', function (string $methode, string $uri) {
        $this->appelApi($methode, str_replace('{id}', (string) $this->simple->id, $uri), $this->insertion, [
            'nom' => 'X', 'prix_cible' => '10',
        ])->assertForbidden();
    })->with([['GET', '/types-paniers'], ['POST', '/types-paniers'], ['GET', '/types-paniers/{id}'], ['PUT', '/types-paniers/{id}'], ['DELETE', '/types-paniers/{id}']]);

    it('liste les types du Jardin par nom', function () {
        $this->appelApi('GET', '/types-paniers', $this->equipe)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nom', 'Panier familial')
            ->assertJsonPath('data.0.prix_cible', '23.70')
            ->assertJsonPath('data.1.nom', 'Panier simple');
    });

    it('crée, montre et modifie un type', function () {
        $id = $this->appelApi('POST', '/types-paniers', $this->equipe, ['nom' => 'Panier solo', 'prix_cible' => '9,5'])
            ->assertCreated()
            ->assertJsonPath('data.prix_cible', '9.50')
            ->json('data.id');

        $this->appelApi('GET', "/types-paniers/{$id}", $this->equipe)->assertOk()->assertJsonPath('data.nom', 'Panier solo');

        $this->appelApi('PATCH', "/types-paniers/{$id}", $this->equipe, ['prix_cible' => '10'])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Panier solo')
            ->assertJsonPath('data.prix_cible', '10.00');
    });

    it('refuse une donnée invalide', function (array $donnees, string $champ) {
        $this->appelApi('POST', '/types-paniers', $this->equipe, $donnees + ['nom' => 'Panier solo', 'prix_cible' => '9.50'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);
    })->with([
        'nom déjà pris' => [['nom' => 'Panier simple'], 'nom'],
        'prix absent' => [['prix_cible' => null], 'prix_cible'],
        'prix négatif' => [['prix_cible' => '-2'], 'prix_cible'],
        'prix pas un nombre' => [['prix_cible' => 'cher'], 'prix_cible'],
    ]);

    it("répond 404 pour un type d'un autre Jardin", function (string $methode) {
        $this->appelApi($methode, "/types-paniers/{$this->typeB->id}", $this->equipe, ['nom' => 'Volé'])->assertNotFound();
    })->with(['GET', 'PATCH', 'DELETE']);

    it('supprime un type inutilisé', function () {
        $this->appelApi('DELETE', "/types-paniers/{$this->familial->id}", $this->equipe)->assertNoContent();

        expect(($this->existe)(TypePanier::class, $this->familial->id))->toBeFalse();
    });

    it('refuse de supprimer un type présent dans des besoins (409, comme le site)', function () {
        DonneesPaniers::besoin(DonneesPaniers::periode($this->a), $this->simple, 10);

        $this->appelApi('DELETE', "/types-paniers/{$this->simple->id}", $this->equipe)
            ->assertConflict()
            ->assertJsonPath('message', 'Le type de panier « Panier simple » est utilisé dans les besoins d’une période et ne peut pas être supprimé.');

        expect(($this->existe)(TypePanier::class, $this->simple->id))->toBeTrue();
    });
});
