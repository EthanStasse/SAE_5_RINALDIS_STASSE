<?php

/*
 * API utilisateurs : boîtiers d'une serre (EF-C-02), réservés à
 * « parametrer-structure ». Jeton en clair renvoyé une seule fois.
 */

use App\Models\Boitier;
use App\Models\Structure;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Tests\Support\AppelsApi;
use Tests\Support\DonneesSerres;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create();
    $this->b = Structure::factory()->create();

    $this->serreA = DonneesSerres::serre($this->a, 'Tunnel nord');
    $this->autreSerreA = DonneesSerres::serre($this->a, 'Abri sud');
    $this->serreB = DonneesSerres::serre($this->b, 'Serre de B');

    [$this->boitierA, $this->jetonBoitierA] = DonneesSerres::boitier($this->serreA, 'Boîtier nord');
    [$this->boitierAutreSerre] = DonneesSerres::boitier($this->autreSerreA, 'Boîtier abri');
    [$this->boitierB] = DonneesSerres::boitier($this->serreB, 'Boîtier B');

    $this->admin = $this->jetonPour(compteDans($this->a, 'admin-structure'));
    $this->equipe = $this->jetonPour(compteDans($this->a, 'equipe'));

    $this->url = "/serres/{$this->serreA->id}/boitiers";
});

function boitierApiFrais(Boitier $boitier): ?Boitier
{
    return app(StructureCourante::class)->sansFiltre(fn () => $boitier->fresh());
}

it('refuse toutes les routes sans jeton', function (string $methode, string $suffixe) {
    $this->appelApi($methode, $this->url.$suffixe)->assertUnauthorized();
})->with([
    ['GET', ''],
    ['POST', ''],
    ['GET', '/1'],
    ['PUT', '/1'],
    ['DELETE', '/1'],
    ['POST', '/1/regenerer-jeton'],
    ['POST', '/1/revoquer'],
]);

it("refuse tout à l'équipe : un jeton donne le droit d'écrire des mesures", function (string $methode, string $suffixe) {
    $this->appelApi($methode, str_replace('{id}', (string) $this->boitierA->id, $this->url.$suffixe), $this->equipe, ['nom' => 'X'])
        ->assertForbidden();
})->with([
    ['GET', ''],
    ['POST', ''],
    ['GET', '/{id}'],
    ['PUT', '/{id}'],
    ['DELETE', '/{id}'],
    ['POST', '/{id}/regenerer-jeton'],
    ['POST', '/{id}/revoquer'],
]);

describe('lecture', function () {
    it("liste les boîtiers de la serre, sans jamais l'empreinte ni le jeton", function () {
        $reponse = $this->appelApi('GET', $this->url, $this->admin)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nom', 'Boîtier nord')
            ->assertJsonPath('data.0.jeton_prefixe', substr($this->jetonBoitierA, 0, 8))
            ->assertJsonPath('data.0.revoque', false)
            ->assertJsonMissingPath('data.0.jeton');

        expect($reponse->getContent())->not->toContain('jeton_hash')->not->toContain($this->jetonBoitierA);
    });

    it('montre un boîtier de la serre', function () {
        $this->appelApi('GET', "{$this->url}/{$this->boitierA->id}", $this->admin)
            ->assertOk()
            ->assertJsonPath('data.id', $this->boitierA->id)
            ->assertJsonPath('data.serre_id', $this->serreA->id);
    });

    it("répond 404 pour le boîtier d'une autre serre du même Jardin", function () {
        $this->appelApi('GET', "{$this->url}/{$this->boitierAutreSerre->id}", $this->admin)->assertNotFound();
    });

    it("répond 404 pour une serre ou un boîtier d'un autre Jardin", function () {
        $this->appelApi('GET', "/serres/{$this->serreB->id}/boitiers", $this->admin)->assertNotFound();
        $this->appelApi('GET', "{$this->url}/{$this->boitierB->id}", $this->admin)->assertNotFound();
    });
});

describe('création', function () {
    it('déclare un boîtier, renvoie son jeton une fois, et ce jeton fonctionne', function () {
        $reponse = $this->appelApi('POST', $this->url, $this->admin, ['nom' => 'Boîtier sud'])
            ->assertCreated()
            ->assertJsonPath('data.nom', 'Boîtier sud')
            ->assertJsonPath('data.serre_id', $this->serreA->id);

        $jeton = $reponse->json('data.jeton');
        expect($jeton)->toBeString()->toHaveLength(Boitier::LONGUEUR_JETON);

        $this->appelApi('GET', '/boitier', $jeton)
            ->assertOk()
            ->assertJsonPath('serre.id', $this->serreA->id);

        // Relu ensuite, le boîtier ne montre plus son jeton.
        $this->appelApi('GET', "{$this->url}/{$reponse->json('data.id')}", $this->admin)
            ->assertOk()
            ->assertJsonMissingPath('data.jeton');
    });

    it('refuse une donnée invalide', function (array $donnees) {
        $this->appelApi('POST', $this->url, $this->admin, $donnees)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nom');
    })->with([
        'nom absent' => [[]],
        'nom trop long' => [['nom' => str_repeat('a', 101)]],
        'nom déjà pris dans le Jardin' => [['nom' => 'Boîtier abri']],
    ]);

    it("accepte le nom d'un boîtier d'un autre Jardin", function () {
        $this->appelApi('POST', $this->url, $this->admin, ['nom' => 'Boîtier B'])->assertCreated();
    });

    it("répond 404 dans la serre d'un autre Jardin", function () {
        $this->appelApi('POST', "/serres/{$this->serreB->id}/boitiers", $this->admin, ['nom' => 'Intrus'])->assertNotFound();
    });
});

describe('modification', function () {
    it('renomme un boîtier sans toucher à son jeton', function () {
        $this->appelApi('PATCH', "{$this->url}/{$this->boitierA->id}", $this->admin, ['nom' => 'Boîtier nord-est'])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Boîtier nord-est')
            ->assertJsonMissingPath('data.jeton');

        $this->appelApi('GET', '/boitier', $this->jetonBoitierA)->assertOk();
    });

    it('refuse un nom déjà pris dans le Jardin', function () {
        $this->appelApi('PUT', "{$this->url}/{$this->boitierA->id}", $this->admin, ['nom' => 'Boîtier abri'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nom.0', 'Un boîtier porte déjà ce nom dans ce Jardin.');
    });

    it("répond 404 pour le boîtier d'une autre serre ou d'un autre Jardin", function () {
        $this->appelApi('PUT', "{$this->url}/{$this->boitierAutreSerre->id}", $this->admin, ['nom' => 'X'])->assertNotFound();
        $this->appelApi('PUT', "{$this->url}/{$this->boitierB->id}", $this->admin, ['nom' => 'X'])->assertNotFound();
    });
});

describe('jeton', function () {
    it("régénère le jeton : l'ancien ne fonctionne plus, le nouveau oui", function () {
        $nouveau = $this->appelApi('POST', "{$this->url}/{$this->boitierA->id}/regenerer-jeton", $this->admin)
            ->assertOk()
            ->json('data.jeton');

        expect($nouveau)->toBeString()->not->toBe($this->jetonBoitierA);
        $this->appelApi('GET', '/boitier', $this->jetonBoitierA)->assertUnauthorized();
        $this->appelApi('GET', '/boitier', $nouveau)->assertOk();
    });

    it('révoque un boîtier : ses envois sont refusés', function () {
        $this->appelApi('POST', "{$this->url}/{$this->boitierA->id}/revoquer", $this->admin)
            ->assertOk()
            ->assertJsonPath('data.revoque', true)
            ->assertJsonMissingPath('data.jeton');

        $this->appelApi('GET', '/boitier', $this->jetonBoitierA)->assertUnauthorized();
    });

    it('réactive un boîtier révoqué en lui donnant un nouveau jeton', function () {
        $this->appelApi('POST', "{$this->url}/{$this->boitierA->id}/revoquer", $this->admin)->assertOk();

        $nouveau = $this->appelApi('POST', "{$this->url}/{$this->boitierA->id}/regenerer-jeton", $this->admin)
            ->assertOk()
            ->assertJsonPath('data.revoque', false)
            ->json('data.jeton');

        $this->appelApi('GET', '/boitier', $nouveau)->assertOk();
    });

    it("n'agit pas sur le boîtier d'une autre serre ou d'un autre Jardin", function (string $action) {
        $this->appelApi('POST', "{$this->url}/{$this->boitierAutreSerre->id}/{$action}", $this->admin)->assertNotFound();
        $this->appelApi('POST', "{$this->url}/{$this->boitierB->id}/{$action}", $this->admin)->assertNotFound();

        expect(boitierApiFrais($this->boitierB)->revoque_le)->toBeNull()
            ->and(boitierApiFrais($this->boitierAutreSerre)->revoque_le)->toBeNull();
    })->with(['regenerer-jeton', 'revoquer']);
});

describe('suppression', function () {
    it("supprime un boîtier qui n'a jamais envoyé de mesure", function () {
        $this->appelApi('DELETE', "{$this->url}/{$this->boitierA->id}", $this->admin)->assertNoContent();

        expect(boitierApiFrais($this->boitierA))->toBeNull();
    });

    it('refuse de supprimer un boîtier qui a envoyé des mesures (409)', function () {
        DonneesSerres::mesure($this->boitierA, '2026-12-01T10:00:00Z');

        $this->appelApi('DELETE', "{$this->url}/{$this->boitierA->id}", $this->admin)
            ->assertConflict()
            ->assertJsonPath('message', 'Le boîtier « Boîtier nord » a envoyé des mesures : révoquez-le plutôt que de le supprimer.');

        expect(boitierApiFrais($this->boitierA))->not->toBeNull();
    });

    it("répond 404 pour le boîtier d'une autre serre ou d'un autre Jardin", function () {
        $this->appelApi('DELETE', "{$this->url}/{$this->boitierAutreSerre->id}", $this->admin)->assertNotFound();
        $this->appelApi('DELETE', "{$this->url}/{$this->boitierB->id}", $this->admin)->assertNotFound();
    });
});
