<?php

use App\Models\Structure;
use Database\Seeders\RolesEtPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);
    $this->jardin = Structure::factory()->create();
});

describe('page Mon panier', function () {
    it('affiche le message de panier vide à un adhérent connecté', function () {
        $adherent = compteDans($this->jardin, 'adherent');

        $this->actingAs($adherent)
            ->get('/panier')
            ->assertOk()
            ->assertSee('Votre panier est vide.');
    });

    it('est accessible aux administrateurs depuis le menu et la page', function () {
        foreach (['admin-reseau', 'admin-structure'] as $role) {
            $admin = compteDans($this->jardin, $role);

            $this->actingAs($admin)
                ->get('/accueil')
                ->assertOk()
                ->assertSee('/panier');

            $this->get('/panier')
                ->assertOk()
                ->assertSee('Votre panier est vide.');
        }
    });

    it("refuse l'accès à un compte insertion", function () {
        $insertion = compteDans($this->jardin, 'insertion');

        $this->actingAs($insertion)
            ->get('/panier')
            ->assertForbidden();
    });

    it("refuse l'accès à un compte bénévole", function () {
        $benevole = compteDans($this->jardin, 'benevole');

        $this->actingAs($benevole)
            ->get('/panier')
            ->assertForbidden();
    });

    it('redirige un visiteur non connecté vers la connexion', function () {
        $this->get('/panier')->assertRedirect('/login');
    });
});
