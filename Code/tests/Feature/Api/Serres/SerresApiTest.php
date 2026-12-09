<?php

/*
 * API utilisateurs : CRUD des serres (EF-C-01).
 * Lecture « voir-serres », gestion « parametrer-structure ».
 */

use App\Enums\Grandeur;
use App\Models\Serre;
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
    $this->serreB = DonneesSerres::serre($this->b, 'Serre de B');

    $this->admin = $this->jetonPour(compteDans($this->a, 'admin-structure'));
    $this->equipe = $this->jetonPour(compteDans($this->a, 'equipe'));
    $this->adherent = $this->jetonPour(compteDans($this->a, 'adherent'));
});

it('refuse toutes les routes sans jeton', function (string $methode, string $uri) {
    $this->appelApi($methode, $uri)->assertUnauthorized();
})->with([
    ['GET', '/serres'],
    ['POST', '/serres'],
    ['GET', '/serres/1'],
    ['PUT', '/serres/1'],
    ['PATCH', '/serres/1'],
    ['DELETE', '/serres/1'],
]);

describe('lecture', function () {
    it('liste les serres du Jardin seulement, avec leurs compteurs', function () {
        DonneesSerres::serre($this->a, 'Abri sud');
        DonneesSerres::boitier($this->serreA, 'Boîtier 1');
        DonneesSerres::alerteSeuil($this->serreA, Grandeur::Temperature, '2026-12-01T10:00:00Z');
        DonneesSerres::alerteSeuil($this->serreA, Grandeur::Humidite, '2026-12-01T10:00:00Z', '2026-12-01T11:00:00Z');

        $this->appelApi('GET', '/serres', $this->equipe)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nom', 'Abri sud')
            ->assertJsonPath('data.1.nom', 'Tunnel nord')
            ->assertJsonPath('data.1.nombre_boitiers', 1)
            ->assertJsonPath('data.1.alertes_ouvertes', 1)
            ->assertJsonMissing(['nom' => 'Serre de B']);
    });

    it('montre une serre du Jardin', function () {
        $this->appelApi('GET', "/serres/{$this->serreA->id}", $this->equipe)
            ->assertOk()
            ->assertJsonPath('data.id', $this->serreA->id)
            ->assertJsonPath('data.nom', 'Tunnel nord')
            ->assertJsonMissingPath('data.structure_id');
    });

    it("répond 404 pour une serre d'un autre Jardin", function () {
        $this->appelApi('GET', "/serres/{$this->serreB->id}", $this->equipe)->assertNotFound();
    });

    it('refuse la lecture sans la permission voir-serres', function () {
        $this->appelApi('GET', '/serres', $this->adherent)->assertForbidden();
        $this->appelApi('GET', "/serres/{$this->serreA->id}", $this->adherent)->assertForbidden();
    });
});

describe('création', function () {
    it('déclare une serre dans le Jardin courant, même si on envoie un autre structure_id', function () {
        $reponse = $this->appelApi('POST', '/serres', $this->admin, [
            'nom' => '  Serre neuve ',
            'emplacement' => '',
            'structure_id' => $this->b->id,
        ])->assertCreated()
            ->assertJsonPath('data.nom', 'Serre neuve')
            ->assertJsonPath('data.emplacement', null)
            ->assertJsonPath('data.nombre_boitiers', 0);

        $serre = app(StructureCourante::class)->sansFiltre(fn () => Serre::find($reponse->json('data.id')));
        expect($serre->structure_id)->toBe($this->a->id);
    });

    it("accepte le nom d'une serre d'un autre Jardin", function () {
        $this->appelApi('POST', '/serres', $this->admin, ['nom' => 'Serre de B'])->assertCreated();
    });

    it('refuse une donnée invalide', function (array $donnees, string $champ) {
        $this->appelApi('POST', '/serres', $this->admin, $donnees)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);
    })->with([
        'nom absent' => [['emplacement' => 'Au fond'], 'nom'],
        'nom trop long' => [['nom' => str_repeat('a', 101)], 'nom'],
        'nom déjà pris' => [['nom' => 'Tunnel nord'], 'nom'],
        'emplacement trop long' => [['nom' => 'X', 'emplacement' => str_repeat('a', 256)], 'emplacement'],
    ]);

    it('donne le message du site pour un nom déjà pris', function () {
        $this->appelApi('POST', '/serres', $this->admin, ['nom' => 'Tunnel nord'])
            ->assertJsonPath('errors.nom.0', 'Une serre porte déjà ce nom dans ce Jardin.');
    });

    it("refuse la création à l'équipe (parametrer-structure)", function () {
        $this->appelApi('POST', '/serres', $this->equipe, ['nom' => 'Serre neuve'])->assertForbidden();
    });
});

describe('modification', function () {
    it('modifie une serre (PUT)', function () {
        $this->appelApi('PUT', "/serres/{$this->serreA->id}", $this->admin, [
            'nom' => 'Tunnel nord bis',
            'emplacement' => 'Parcelle 3',
        ])->assertOk()
            ->assertJsonPath('data.nom', 'Tunnel nord bis')
            ->assertJsonPath('data.emplacement', 'Parcelle 3');
    });

    it('ne modifie que les champs envoyés (PATCH)', function () {
        $this->appelApi('PATCH', "/serres/{$this->serreA->id}", $this->admin, ['emplacement' => 'Parcelle 3'])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Tunnel nord')
            ->assertJsonPath('data.emplacement', 'Parcelle 3');
    });

    it("garde son propre nom lors d'une modification", function () {
        $this->appelApi('PUT', "/serres/{$this->serreA->id}", $this->admin, ['nom' => 'Tunnel nord'])->assertOk();
    });

    it('refuse un nom déjà pris par une autre serre du Jardin', function () {
        DonneesSerres::serre($this->a, 'Abri sud');

        $this->appelApi('PUT', "/serres/{$this->serreA->id}", $this->admin, ['nom' => 'Abri sud'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nom');
    });

    it("répond 404 pour une serre d'un autre Jardin", function () {
        $this->appelApi('PUT', "/serres/{$this->serreB->id}", $this->admin, ['nom' => 'Volée'])->assertNotFound();

        expect(app(StructureCourante::class)->sansFiltre(fn () => $this->serreB->fresh()->nom))->toBe('Serre de B');
    });

    it("refuse la modification à l'équipe", function () {
        $this->appelApi('PUT', "/serres/{$this->serreA->id}", $this->equipe, ['nom' => 'X'])->assertForbidden();
    });
});

describe('suppression', function () {
    it('supprime une serre sans boîtier', function () {
        $this->appelApi('DELETE', "/serres/{$this->serreA->id}", $this->admin)->assertNoContent();

        expect(app(StructureCourante::class)->sansFiltre(fn () => Serre::find($this->serreA->id)))->toBeNull();
    });

    it('refuse de supprimer une serre équipée de boîtiers (409, comme le site)', function () {
        DonneesSerres::boitier($this->serreA, 'Boîtier 1');

        $this->appelApi('DELETE', "/serres/{$this->serreA->id}", $this->admin)
            ->assertConflict()
            ->assertJsonPath('message', 'La serre « Tunnel nord » a des boîtiers : révoquez-les plutôt que de supprimer la serre.');

        expect(app(StructureCourante::class)->sansFiltre(fn () => Serre::find($this->serreA->id)))->not->toBeNull();
    });

    it("répond 404 pour une serre d'un autre Jardin", function () {
        $this->appelApi('DELETE', "/serres/{$this->serreB->id}", $this->admin)->assertNotFound();
    });

    it("refuse la suppression à l'équipe", function () {
        $this->appelApi('DELETE', "/serres/{$this->serreA->id}", $this->equipe)->assertForbidden();
    });
});
