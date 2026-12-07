<?php

use App\Models\Structure;
use Database\Seeders\RolesEtPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);
    $this->jardin = Structure::factory()->create();
});

describe('remplacement de la page Mon panier par la gestion des périodes', function () {
    it('refuse l’ancienne page aux adhérents', function () {
        $adherent = compteDans($this->jardin, 'adherent');

        $this->actingAs($adherent)
            ->get('/paniers/periodes')
            ->assertForbidden();
    });

    it('permet à l’insertion de consulter les périodes', function () {
        $insertion = compteDans($this->jardin, 'insertion');

        $this->actingAs($insertion)
            ->get('/paniers/periodes')
            ->assertOk()
            ->assertSee('Périodes de paniers')
            ->assertDontSee('Votre panier est vide.');
    });

    it("refuse l'accès à un compte bénévole", function () {
        $benevole = compteDans($this->jardin, 'benevole');

        $this->actingAs($benevole)
            ->get('/paniers/periodes')
            ->assertForbidden();
    });

    it('redirige un visiteur non connecté vers la connexion', function () {
        $this->get('/paniers/periodes')->assertRedirect('/login');
    });

    it('redirige /paniers vers la liste des périodes', function () {
        $this->actingAs(compteDans($this->jardin, 'equipe'))
            ->get('/paniers')
            ->assertRedirect('/paniers/periodes');
    });
});
