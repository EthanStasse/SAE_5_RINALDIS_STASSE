<?php

/*
 * API utilisateurs : Jardins du réseau (CDC §1), « gerer-structures ».
 * Réservé à l'administrateur du réseau, qui voit tous les Jardins.
 */

use App\Models\Structure;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Support\AppelsApi;
use Tests\Support\DonneesSerres;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create(['nom_commercial' => 'Jardin A']);
    $this->b = Structure::factory()->create(['nom_commercial' => 'Jardin B']);

    $this->reseau = $this->jetonPour(compteDans($this->a, 'admin-reseau'));
    $this->admin = $this->jetonPour(compteDans($this->a, 'admin-structure'));
    compteDans($this->b, 'equipe');
});

it('refuse toutes les routes sans jeton', function (string $methode, string $uri) {
    $this->appelApi($methode, $uri)->assertUnauthorized();
})->with([
    ['GET', '/structures'],
    ['POST', '/structures'],
    ['GET', '/structures/1'],
    ['PUT', '/structures/1'],
    ['PATCH', '/structures/1'],
    ['DELETE', '/structures/1'],
]);

it('refuse toutes les routes sans la permission gerer-structures', function (string $methode, string $uri) {
    $uri = str_replace('{a}', (string) $this->a->id, $uri);

    $this->appelApi($methode, $uri, $this->admin, ['nom_commercial' => 'Renommé'])->assertForbidden();

    expect($this->a->fresh()->nom_commercial)->toBe('Jardin A');
})->with([
    ['GET', '/structures'],
    ['POST', '/structures'],
    ['GET', '/structures/{a}'],
    ['PUT', '/structures/{a}'],
    ['PATCH', '/structures/{a}'],
    ['DELETE', '/structures/{a}'],
]);

describe('lecture', function () {
    it('liste tous les Jardins du réseau', function () {
        $this->appelApi('GET', '/structures', $this->reseau)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nom_commercial', 'Jardin A')
            ->assertJsonPath('data.1.nom_commercial', 'Jardin B');
    });

    it('montre un autre Jardin que le Jardin courant', function () {
        $this->appelApi('GET', "/structures/{$this->b->id}", $this->reseau)
            ->assertOk()
            ->assertJsonPath('data.id', $this->b->id)
            ->assertJsonPath('data.nom_commercial', 'Jardin B');
    });

    it("répond 404 pour un Jardin qui n'existe pas", function () {
        $this->appelApi('GET', '/structures/999999', $this->reseau)->assertNotFound();
    });
});

describe('création', function () {
    it('crée un Jardin, avec ses coordonnées bancaires chiffrées et jamais renvoyées', function () {
        $reponse = $this->appelApi('POST', '/structures', $this->reseau, [
            'nom_commercial' => 'Jardin C',
            'siret' => '123 456 789 00012',
            'email' => 'contact@jardin-c.test',
            'assujettie_tva' => true,
            'bic' => 'agrifrpp',
            'iban' => 'fr76 3000 6000 0112 3456 7890 189',
            'ics' => 'FR12ZZZ123456',
            'modules_actifs' => ['serres', 'paniers'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.nom_commercial', 'Jardin C')
            ->assertJsonPath('data.siret', '12345678900012')
            ->assertJsonPath('data.actif', true)
            ->assertJsonPath('data.modules_actifs', ['serres', 'paniers'])
            ->assertJsonPath('data.iban_renseigne', true)
            ->assertJsonPath('data.bic_renseigne', true)
            ->assertJsonPath('data.ics_renseigne', true)
            ->assertJsonMissingPath('data.iban')
            ->assertJsonMissingPath('data.bic')
            ->assertJsonMissingPath('data.ics');

        expect($reponse->getContent())->not->toContain('FR763000')->not->toContain('AGRIFRPP');

        $structure = Structure::query()->findOrFail($reponse->json('data.id'));
        expect($structure->iban)->toBe('FR7630006000011234567890189')
            ->and($structure->bic)->toBe('AGRIFRPP')
            ->and(DB::table('structures')->where('id', $structure->id)->value('iban'))
            ->not->toContain('FR7630006000011234567890189');
    });

    it('refuse des données invalides', function (array $donnees, string $champ) {
        $this->appelApi('POST', '/structures', $this->reseau, $donnees + ['nom_commercial' => 'Jardin C'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);

        expect(Structure::query()->count())->toBe(2);
    })->with([
        'nom vide' => [['nom_commercial' => ''], 'nom_commercial'],
        'SIRET trop court' => [['siret' => '12345'], 'siret'],
        'IBAN invalide' => [['iban' => 'pas un iban'], 'iban'],
        'BIC invalide' => [['bic' => 'ABC'], 'bic'],
        'adresse invalide' => [['email' => 'pas-une-adresse'], 'email'],
        'site invalide' => [['site_web' => 'pas un site'], 'site_web'],
        'modules non listés' => [['modules_actifs' => 'serres'], 'modules_actifs'],
    ]);
});

describe('modification', function () {
    it('PATCH ne change que les champs envoyés', function () {
        $this->appelApi('PATCH', "/structures/{$this->b->id}", $this->reseau, ['telephone' => '03 29 00 00 00', 'actif' => false])
            ->assertOk()
            ->assertJsonPath('data.nom_commercial', 'Jardin B')
            ->assertJsonPath('data.telephone', '03 29 00 00 00')
            ->assertJsonPath('data.actif', false);
    });

    it('PUT exige le nom commercial', function () {
        $this->appelApi('PUT', "/structures/{$this->b->id}", $this->reseau, ['telephone' => '03 29 00 00 00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nom_commercial');
    });

    it("efface l'IBAN quand on envoie null", function () {
        $this->b->forceFill(['iban' => 'FR7630006000011234567890189'])->save();

        $this->appelApi('PATCH', "/structures/{$this->b->id}", $this->reseau, ['iban' => null])
            ->assertOk()
            ->assertJsonPath('data.iban_renseigne', false);

        expect($this->b->fresh()->iban)->toBeNull();
    });
});

describe('suppression', function () {
    it('supprime un Jardin vide', function () {
        $vide = Structure::factory()->create();

        $this->appelApi('DELETE', "/structures/{$vide->id}", $this->reseau)->assertNoContent();

        expect(Structure::query()->find($vide->id))->toBeNull();
    });

    it('refuse (409) de supprimer un Jardin qui a des comptes', function () {
        $this->appelApi('DELETE', "/structures/{$this->b->id}", $this->reseau)
            ->assertConflict()
            ->assertJsonPath('message', 'Le Jardin « Jardin B » a des comptes ou des données : désactivez-le plutôt que de le supprimer.');

        expect(Structure::query()->find($this->b->id))->not->toBeNull();
    });

    it('refuse (409) de supprimer un Jardin sans compte mais avec des données', function () {
        $c = Structure::factory()->create();
        DonneesSerres::serre($c, 'Serre de C');

        $this->appelApi('DELETE', "/structures/{$c->id}", $this->reseau)->assertConflict();

        expect(Structure::query()->find($c->id))->not->toBeNull();
    });

    it("répond 404 pour un Jardin qui n'existe pas", function () {
        $this->appelApi('DELETE', '/structures/999999', $this->reseau)->assertNotFound();
    });
});
