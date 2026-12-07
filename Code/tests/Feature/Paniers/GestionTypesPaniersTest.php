<?php

use App\Livewire\Paniers\GestionTypesPaniers;
use App\Models\BesoinPanier;
use App\Models\Periode;
use App\Models\Structure;
use App\Models\TypePanier;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    [$this->a, $this->b, $this->typeA, $this->typeB] = app(StructureCourante::class)
        ->sansFiltre(function () {
            $a = Structure::factory()->create(['nom_commercial' => 'Jardin A']);
            $b = Structure::factory()->create(['nom_commercial' => 'Jardin B']);

            return [
                $a,
                $b,
                TypePanier::factory()->create([
                    'structure_id' => $a->id,
                    'nom' => 'Panier simple',
                ]),
                TypePanier::factory()->create([
                    'structure_id' => $b->id,
                    'nom' => 'Panier familial',
                ]),
            ];
        });
});

describe('page des types de paniers (EF-A-02)', function () {
    it('envoie un visiteur vers la connexion', function () {
        $this->get('/paniers/types')->assertRedirect('/login');
    });

    it('refuse la page à l’insertion', function () {
        $this->actingAs(compteDans($this->a, 'insertion'))
            ->get('/paniers/types')
            ->assertForbidden();
    });

    it('permet aux administrateurs et à l’équipe de gérer les types de paniers', function (string $role) {
        $this->actingAs(compteDans($this->a, $role))
            ->get('/paniers/types')
            ->assertOk()
            ->assertSee('Ajouter un type de panier');
    })->with([
        'admin réseau' => 'admin-reseau',
        'admin structure' => 'admin-structure',
        'équipe' => 'equipe',
    ]);

    it('refuse la page aux bénévoles et aux adhérents', function (string $role) {
        $this->actingAs(compteDans($this->a, $role))
            ->get('/paniers/types')
            ->assertForbidden();
    })->with([
        'bénévole' => 'benevole',
        'adhérent' => 'adherent',
    ]);
});

describe('gestion des types de paniers (EF-A-02)', function () {
    it('crée un type de panier dans le Jardin courant avec un prix saisi avec une virgule', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->call('creer')
            ->set('nom', '  Panier familial ')
            ->set('prixCible', '23,70')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertSet('formulaireOuvert', false)
            ->assertSee('Le type de panier « Panier familial » a été ajouté.');

        $type = TypePanier::where('nom', 'Panier familial')->firstOrFail();

        expect($type->structure_id)->toBe($this->a->id)
            ->and($type->prix_cible)->toBe('23.70');
    });

    it('accepte un prix cible saisi avec un point', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->call('creer')
            ->set('nom', 'Panier familial')
            ->set('prixCible', '23.70')
            ->call('enregistrer')
            ->assertHasNoErrors();

        expect(TypePanier::where('nom', 'Panier familial')->firstOrFail()->prix_cible)->toBe('23.70');
    });

    it('exige un nom', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->call('creer')
            ->set('nom', '')
            ->call('enregistrer')
            ->assertHasErrors(['nom' => 'required'])
            ->assertSee('Le nom du type de panier est obligatoire.');
    });

    it('refuse un prix cible nul ou négatif', function (string $prix) {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->call('creer')
            ->set('nom', 'Panier familial')
            ->set('prixCible', $prix)
            ->call('enregistrer')
            ->assertHasErrors('prixCible');
    })->with([
        'nul' => '0',
        'négatif' => '-1.00',
    ]);

    it('refuse deux types de même nom dans un Jardin', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->call('creer')
            ->set('nom', 'Panier simple')
            ->set('prixCible', '13.80')
            ->call('enregistrer')
            ->assertHasErrors(['nom' => 'unique']);
    });

    it('accepte le même nom de type dans un autre Jardin', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->call('creer')
            ->set('nom', 'Panier familial')
            ->set('prixCible', '23.70')
            ->call('enregistrer')
            ->assertHasNoErrors();
    });

    it('modifie un type du Jardin courant sans rejeter son nom actuel', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->call('modifier', $this->typeA->id)
            ->assertSet('prixCible', '13.80')
            ->set('prixCible', '14,00')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertSee('Le type de panier « Panier simple » a été modifié.');

        expect(DB::table('types_paniers')->where('id', $this->typeA->id)->value('prix_cible'))->toBe('14.00');
    });

    it('supprime un type qui n’est utilisé dans aucun besoin', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->call('supprimer', $this->typeA->id)
            ->assertSee('Le type de panier « Panier simple » a été supprimé.');

        expect(DB::table('types_paniers')->where('id', $this->typeA->id)->exists())->toBeFalse();
    });

    it('explique pourquoi un type utilisé dans les besoins ne peut pas être supprimé', function () {
        agirDans($this->a, 'equipe');
        $periode = Periode::factory()->create(['structure_id' => $this->a->id]);
        BesoinPanier::create([
            'structure_id' => $this->a->id,
            'periode_id' => $periode->id,
            'type_panier_id' => $this->typeA->id,
            'nombre_paniers' => 25,
        ]);

        Livewire::test(GestionTypesPaniers::class)
            ->call('supprimer', $this->typeA->id)
            ->assertHasErrors('suppression')
            ->assertSee('est utilisé dans les besoins d’une période et ne peut pas être supprimé.');

        expect(DB::table('types_paniers')->where('id', $this->typeA->id)->exists())->toBeTrue();
    });

    it('interdit à l’insertion de charger directement le composant', function () {
        agirDans($this->a, 'insertion');

        Livewire::test(GestionTypesPaniers::class)
            ->assertForbidden();
    });

    it('ne trouve pas le type d’un autre Jardin lors d’une modification ou suppression', function (string $action) {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->call($action, $this->typeB->id)
            ->assertNotFound();

        expect(DB::table('types_paniers')->where('id', $this->typeB->id)->exists())->toBeTrue();
    })->with(['modifier', 'supprimer']);

    it('n’écrit jamais dans un autre Jardin, même si son identifiant est forcé', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionTypesPaniers::class)
            ->set('typeEnCours', $this->typeB->id)
            ->set('nom', 'Paniers piratés')
            ->set('prixCible', '50.00')
            ->call('enregistrer')
            ->assertNotFound();

        expect(DB::table('types_paniers')->where('id', $this->typeB->id)->value('nom'))->toBe('Panier familial');
    });
});
