<?php

use App\Livewire\Paniers\GestionLegumes;
use App\Models\Legume;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\Structure;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    [$this->a, $this->b, $this->legumeA, $this->legumeB] = app(StructureCourante::class)
        ->sansFiltre(function () {
            $a = Structure::factory()->create(['nom_commercial' => 'Jardin A']);
            $b = Structure::factory()->create(['nom_commercial' => 'Jardin B']);

            return [
                $a,
                $b,
                Legume::factory()->create([
                    'structure_id' => $a->id,
                    'nom' => 'Carottes',
                ]),
                Legume::factory()->create([
                    'structure_id' => $b->id,
                    'nom' => 'Tomates',
                ]),
            ];
        });
});

describe('page des légumes (EF-A-01)', function () {
    it('envoie un visiteur vers la connexion', function () {
        $this->get('/paniers/legumes')->assertRedirect('/login');
    });

    it('refuse la page à l’insertion', function () {
        $this->actingAs(compteDans($this->a, 'insertion'))
            ->get('/paniers/legumes')
            ->assertForbidden();
    });

    it('permet aux administrateurs et à l’équipe de gérer les légumes', function (string $role) {
        $this->actingAs(compteDans($this->a, $role))
            ->get('/paniers/legumes')
            ->assertOk()
            ->assertSee('Ajouter un légume');
    })->with([
        'admin réseau' => 'admin-reseau',
        'admin structure' => 'admin-structure',
        'équipe' => 'equipe',
    ]);

    it('refuse la page aux bénévoles et aux adhérents', function (string $role) {
        $this->actingAs(compteDans($this->a, $role))
            ->get('/paniers/legumes')
            ->assertForbidden();
    })->with([
        'bénévole' => 'benevole',
        'adhérent' => 'adherent',
    ]);
});

describe('gestion des légumes (EF-A-01)', function () {
    it('crée un légume dans le Jardin courant avec un prix saisi avec une virgule', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call('creer')
            ->set('nom', '  Courgettes ')
            ->set('unite', 'kg')
            ->set('prixUnitaire', '1,80')
            ->set('pas', '0,100')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertSet('formulaireOuvert', false)
            ->assertSee('Le légume « Courgettes » a été ajouté.');

        $legume = Legume::where('nom', 'Courgettes')->firstOrFail();

        expect($legume->structure_id)->toBe($this->a->id)
            ->and($legume->prix_unitaire)->toBe('1.80')
            ->and($legume->pas)->toBe('0.100');
    });

    it('accepte un prix saisi avec un point', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call('creer')
            ->set('nom', 'Courgettes')
            ->set('unite', 'kg')
            ->set('prixUnitaire', '1.80')
            ->set('pas', '0.100')
            ->call('enregistrer')
            ->assertHasNoErrors();

        expect(Legume::where('nom', 'Courgettes')->firstOrFail()->prix_unitaire)->toBe('1.80');
    });

    it('exige un nom', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call('creer')
            ->set('nom', '')
            ->call('enregistrer')
            ->assertHasErrors(['nom' => 'required'])
            ->assertSee('Le nom du légume est obligatoire.');
    });

    it('refuse un prix nul ou négatif', function (string $prix) {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call('creer')
            ->set('nom', 'Courgettes')
            ->set('unite', 'kg')
            ->set('prixUnitaire', $prix)
            ->set('pas', '0.100')
            ->call('enregistrer')
            ->assertHasErrors('prixUnitaire');
    })->with([
        'nul' => '0',
        'négatif' => '-1.00',
    ]);

    it('refuse un pas nul ou négatif', function (string $pas) {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call('creer')
            ->set('nom', 'Courgettes')
            ->set('unite', 'kg')
            ->set('prixUnitaire', '1.80')
            ->set('pas', $pas)
            ->call('enregistrer')
            ->assertHasErrors('pas');
    })->with([
        'nul' => '0',
        'négatif' => '-0.100',
    ]);

    it('refuse deux légumes de même nom dans un Jardin', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call('creer')
            ->set('nom', 'Carottes')
            ->set('unite', 'kg')
            ->set('prixUnitaire', '1.80')
            ->set('pas', '0.100')
            ->call('enregistrer')
            ->assertHasErrors(['nom' => 'unique']);
    });

    it('accepte le même nom de légume dans un autre Jardin', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call('creer')
            ->set('nom', 'Tomates')
            ->set('unite', 'kg')
            ->set('prixUnitaire', '1.80')
            ->set('pas', '0.100')
            ->call('enregistrer')
            ->assertHasNoErrors();
    });

    it('modifie un légume du Jardin courant sans rejeter son nom actuel', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call('modifier', $this->legumeA->id)
            ->assertSet('prixUnitaire', '1.80')
            ->assertSet('pas', '0.100')
            ->set('prixUnitaire', '2,00')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertSee('Le légume « Carottes » a été modifié.');

        expect(DB::table('legumes')->where('id', $this->legumeA->id)->value('prix_unitaire'))->toBe('2.00');
    });

    it('supprime un légume qui n’est utilisé dans aucun stock', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call('supprimer', $this->legumeA->id)
            ->assertSee('Le légume « Carottes » a été supprimé.');

        expect(DB::table('legumes')->where('id', $this->legumeA->id)->exists())->toBeFalse();
    });

    it('explique pourquoi un légume utilisé dans un stock ne peut pas être supprimé', function () {
        agirDans($this->a, 'equipe');
        $periode = Periode::factory()->create(['structure_id' => $this->a->id]);
        LigneStock::create([
            'structure_id' => $this->a->id,
            'periode_id' => $periode->id,
            'legume_id' => $this->legumeA->id,
            'quantite' => '1.000',
        ]);

        Livewire::test(GestionLegumes::class)
            ->call('supprimer', $this->legumeA->id)
            ->assertHasErrors('suppression')
            ->assertSee('est utilisé dans le stock d’une période et ne peut pas être supprimé.');

        expect(DB::table('legumes')->where('id', $this->legumeA->id)->exists())->toBeTrue();
    });

    it('interdit à l’insertion de charger directement le composant', function () {
        agirDans($this->a, 'insertion');

        Livewire::test(GestionLegumes::class)
            ->assertForbidden();
    });

    it('ne trouve pas le légume d’un autre Jardin lors d’une modification ou suppression', function (string $action) {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->call($action, $this->legumeB->id)
            ->assertNotFound();

        expect(DB::table('legumes')->where('id', $this->legumeB->id)->exists())->toBeTrue();
    })->with(['modifier', 'supprimer']);

    it('n’écrit jamais dans un autre Jardin, même si son identifiant est forcé', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(GestionLegumes::class)
            ->set('legumeEnCours', $this->legumeB->id)
            ->set('nom', 'Piraté')
            ->set('unite', 'kg')
            ->set('prixUnitaire', '1.80')
            ->set('pas', '0.100')
            ->call('enregistrer')
            ->assertNotFound();

        expect(DB::table('legumes')->where('id', $this->legumeB->id)->value('nom'))->toBe('Tomates');
    });
});
