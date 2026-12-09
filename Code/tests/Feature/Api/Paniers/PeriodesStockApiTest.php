<?php

/*
 * API utilisateurs : périodes (CRUD), stock et besoins d'une période.
 * Lecture « voir-paniers », écriture « gerer-paniers ». Une période dont la
 * composition est validée est figée : 409 sur elle, son stock et ses besoins.
 */

use App\Models\BesoinPanier;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\Structure;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Tests\Support\AppelsApi;
use Tests\Support\DonneesPaniers;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create();
    $this->b = Structure::factory()->create();

    $this->decembre = DonneesPaniers::periode($this->a, '2026-12-01', '2026-12-31');
    $this->novembre = DonneesPaniers::periode($this->a, '2026-11-01', '2026-11-30');
    $this->periodeB = DonneesPaniers::periode($this->b);

    $this->carottes = DonneesPaniers::legume($this->a, 'Carottes');
    $this->poireaux = DonneesPaniers::legume($this->a, 'Poireaux', '3.00');
    $this->legumeB = DonneesPaniers::legume($this->b, 'Courges de B');
    $this->simple = DonneesPaniers::type($this->a, 'Panier simple');
    $this->familial = DonneesPaniers::type($this->a, 'Panier familial', '23.70');
    $this->typeB = DonneesPaniers::type($this->b, 'Panier de B');

    $this->equipeUser = compteDans($this->a, 'equipe');
    $this->equipe = $this->jetonPour($this->equipeUser);
    $this->insertion = $this->jetonPour(compteDans($this->a, 'insertion'));
    $this->benevole = $this->jetonPour(compteDans($this->a, 'benevole'));

    $this->sansFiltre = fn (callable $f) => app(StructureCourante::class)->sansFiltre($f);
});

describe('périodes', function () {
    it('refuse sans jeton', function (string $methode, string $uri) {
        $this->appelApi($methode, $uri)->assertUnauthorized();
    })->with([['GET', '/periodes'], ['POST', '/periodes'], ['GET', '/periodes/1'], ['PATCH', '/periodes/1'], ['DELETE', '/periodes/1']]);

    it('liste les périodes du Jardin, les plus récentes en premier, avec leur état', function () {
        $composition = DonneesPaniers::composition($this->novembre, $this->equipeUser);

        $this->appelApi('GET', '/periodes', $this->insertion)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $this->decembre->id)
            ->assertJsonPath('data.0.debut', '2026-12-01')
            ->assertJsonPath('data.0.tolerance_pourcent', '10.00')
            ->assertJsonPath('data.0.est_validee', false)
            ->assertJsonPath('data.1.est_validee', true)
            ->assertJsonPath('data.1.composition_validee_id', $composition->id);
    });

    it('refuse la lecture sans voir-paniers', function () {
        $this->appelApi('GET', '/periodes', $this->benevole)->assertForbidden();
        $this->appelApi('GET', "/periodes/{$this->decembre->id}", $this->benevole)->assertForbidden();
    });

    it("répond 404 pour une période d'un autre Jardin", function (string $methode, string $suffixe) {
        $this->appelApi($methode, "/periodes/{$this->periodeB->id}{$suffixe}", $this->equipe, ['fin' => '2026-12-30'])
            ->assertNotFound();
    })->with([
        ['GET', ''], ['PATCH', ''], ['DELETE', ''],
        ['GET', '/stock'], ['PUT', '/stock'], ['GET', '/besoins'], ['PUT', '/besoins'],
    ]);

    it('crée une période, avec 10 % de tolérance par défaut', function () {
        $this->appelApi('POST', '/periodes', $this->equipe, [
            'type' => 'semaine', 'debut' => '2027-01-04', 'fin' => '2027-01-10',
        ])->assertCreated()
            ->assertJsonPath('data.type', 'semaine')
            ->assertJsonPath('data.fin', '2027-01-10')
            ->assertJsonPath('data.tolerance_pourcent', '10.00')
            ->assertJsonPath('data.est_validee', false);
    });

    it('refuse une donnée invalide', function (array $donnees, string $champ) {
        $this->appelApi('POST', '/periodes', $this->equipe, $donnees + [
            'type' => 'mois', 'debut' => '2027-01-01', 'fin' => '2027-01-31', 'tolerance_pourcent' => 5,
        ])->assertUnprocessable()->assertJsonValidationErrors($champ);
    })->with([
        'type inconnu' => [['type' => 'annee'], 'type'],
        'même type et même début' => [['debut' => '2026-12-01', 'fin' => '2026-12-31'], 'debut'],
        'fin avant début' => [['fin' => '2026-12-15'], 'fin'],
        'date mal écrite' => [['debut' => '01/01/2027'], 'debut'],
        'tolérance hors bornes' => [['tolerance_pourcent' => 101], 'tolerance_pourcent'],
        'tolérance décimale' => [['tolerance_pourcent' => 5.5], 'tolerance_pourcent'],
    ]);

    it('refuse la création sans gerer-paniers', function () {
        $this->appelApi('POST', '/periodes', $this->insertion, [
            'type' => 'mois', 'debut' => '2027-01-01', 'fin' => '2027-01-31',
        ])->assertForbidden();
    });

    it('modifie une période (PATCH garde les autres champs)', function () {
        $this->appelApi('PATCH', "/periodes/{$this->decembre->id}", $this->equipe, ['tolerance_pourcent' => 15])
            ->assertOk()
            ->assertJsonPath('data.tolerance_pourcent', '15.00')
            ->assertJsonPath('data.debut', '2026-12-01')
            ->assertJsonPath('data.fin', '2026-12-31');
    });

    it('supprime une période avec son stock et ses besoins', function () {
        DonneesPaniers::stock($this->decembre, $this->carottes, '10');
        DonneesPaniers::besoin($this->decembre, $this->simple, 5);

        $this->appelApi('DELETE', "/periodes/{$this->decembre->id}", $this->equipe)->assertNoContent();

        ($this->sansFiltre)(function () {
            expect(Periode::find($this->decembre->id))->toBeNull()
                ->and(LigneStock::where('periode_id', $this->decembre->id)->count())->toBe(0)
                ->and(BesoinPanier::where('periode_id', $this->decembre->id)->count())->toBe(0);
        });
    });

    it('refuse de supprimer une période qui a un brouillon de composition (409)', function () {
        DonneesPaniers::composition($this->decembre);

        $this->appelApi('DELETE', "/periodes/{$this->decembre->id}", $this->equipe)->assertConflict();
    });

    it('refuse la suppression sans gerer-paniers', function () {
        $this->appelApi('DELETE', "/periodes/{$this->decembre->id}", $this->insertion)->assertForbidden();
    });
});

describe('stock et besoins', function () {
    it('donne tous les légumes du Jardin avec la quantité saisie ou null', function () {
        DonneesPaniers::stock($this->decembre, $this->poireaux, '60');

        $this->appelApi('GET', "/periodes/{$this->decembre->id}/stock", $this->insertion)
            ->assertOk()
            ->assertJsonPath('est_validee', false)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nom', 'Carottes')
            ->assertJsonPath('data.0.quantite', null)
            ->assertJsonPath('data.1.legume_id', $this->poireaux->id)
            ->assertJsonPath('data.1.quantite', '60.000')
            ->assertJsonPath('data.1.prix_unitaire', '3.00');
    });

    it('donne tous les types du Jardin avec le nombre de paniers ou null', function () {
        DonneesPaniers::besoin($this->decembre, $this->simple, 25);

        $this->appelApi('GET', "/periodes/{$this->decembre->id}/besoins", $this->insertion)
            ->assertOk()
            ->assertJsonPath('data.0.nom', 'Panier familial')
            ->assertJsonPath('data.0.nombre_paniers', null)
            ->assertJsonPath('data.1.nombre_paniers', 25);
    });

    it('enregistre le stock comme le site : virgule acceptée, vide = 0, légumes absents inchangés', function () {
        DonneesPaniers::stock($this->decembre, $this->poireaux, '60');

        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/stock", $this->equipe, [
            'stock' => [['legume_id' => $this->carottes->id, 'quantite' => '120,5']],
        ])->assertOk()
            ->assertJsonPath('data.0.quantite', '120.500')
            ->assertJsonPath('data.1.quantite', '60.000');

        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/stock", $this->equipe, [
            'stock' => [['legume_id' => $this->poireaux->id, 'quantite' => null]],
        ])->assertOk()->assertJsonPath('data.1.quantite', '0.000');
    });

    it('enregistre les besoins comme le site : 0 supprime le besoin', function () {
        DonneesPaniers::besoin($this->decembre, $this->familial, 15);

        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/besoins", $this->equipe, [
            'besoins' => [
                ['type_panier_id' => $this->simple->id, 'nombre_paniers' => 25],
                ['type_panier_id' => $this->familial->id, 'nombre_paniers' => 0],
            ],
        ])->assertOk()
            ->assertJsonPath('data.0.nombre_paniers', null)
            ->assertJsonPath('data.1.nombre_paniers', 25);

        expect(($this->sansFiltre)(fn () => BesoinPanier::where('periode_id', $this->decembre->id)->count()))->toBe(1);
    });

    it('refuse un stock invalide sans rien enregistrer', function (array $ligne, string $champ) {
        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/stock", $this->equipe, [
            'stock' => [$ligne + ['legume_id' => $this->carottes->id]],
        ])->assertUnprocessable()->assertJsonValidationErrors($champ);

        expect(($this->sansFiltre)(fn () => LigneStock::count()))->toBe(0);
    })->with([
        'négatif' => [['quantite' => '-1'], 'stock.0.quantite'],
        'quatre décimales' => [['quantite' => '1.2345'], 'stock.0.quantite'],
        'pas un nombre' => [['quantite' => 'beaucoup'], 'stock.0.quantite'],
        'légume inconnu' => [['legume_id' => 999999], 'stock.0.legume_id'],
    ]);

    it("refuse un légume ou un type d'un autre Jardin (422)", function () {
        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/stock", $this->equipe, [
            'stock' => [['legume_id' => $this->legumeB->id, 'quantite' => '5']],
        ])->assertUnprocessable()
            ->assertJsonPath('errors', ['stock.0.legume_id' => ['Ce légume n’existe pas dans ce Jardin.']]);

        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/besoins", $this->equipe, [
            'besoins' => [['type_panier_id' => $this->typeB->id, 'nombre_paniers' => 5]],
        ])->assertUnprocessable()->assertJsonValidationErrors('besoins.0.type_panier_id');
    });

    it('refuse des besoins invalides', function (array $corps, string $champ) {
        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/besoins", $this->equipe, $corps)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);
    })->with([
        'liste absente' => [[], 'besoins'],
        'nombre décimal' => [['besoins' => [['type_panier_id' => 1, 'nombre_paniers' => 2.5]]], 'besoins.0.nombre_paniers'],
        'nombre trop grand pour la base' => [['besoins' => [['type_panier_id' => 1, 'nombre_paniers' => 2_147_483_648]]], 'besoins.0.nombre_paniers'],
    ]);

    it('refuse un type en double', function () {
        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/besoins", $this->equipe, [
            'besoins' => [
                ['type_panier_id' => $this->simple->id, 'nombre_paniers' => 1],
                ['type_panier_id' => $this->simple->id, 'nombre_paniers' => 2],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('besoins.0.type_panier_id');
    });

    it("refuse l'écriture sans gerer-paniers", function () {
        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/stock", $this->insertion, ['stock' => []])->assertForbidden();
        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/besoins", $this->insertion, ['besoins' => []])->assertForbidden();
    });

    it('refuse la lecture sans voir-paniers', function () {
        $this->appelApi('GET', "/periodes/{$this->decembre->id}/stock", $this->benevole)->assertForbidden();
        $this->appelApi('GET', "/periodes/{$this->decembre->id}/besoins", $this->benevole)->assertForbidden();
    });
});

describe('période validée : figée (409)', function () {
    beforeEach(function () {
        DonneesPaniers::stock($this->decembre, $this->carottes, '10');
        DonneesPaniers::besoin($this->decembre, $this->simple, 5);
        DonneesPaniers::composition($this->decembre, $this->equipeUser);
    });

    it('refuse de modifier la période, son stock ou ses besoins', function (string $methode, string $suffixe, array $corps) {
        $corps = json_decode(str_replace(['"{legume}"', '"{type}"'], [(string) $this->carottes->id, (string) $this->simple->id], json_encode($corps)), true);

        $this->appelApi($methode, "/periodes/{$this->decembre->id}{$suffixe}", $this->equipe, $corps)
            ->assertConflict()
            ->assertJsonPath('message', 'La composition de cette période est validée : la période, son stock et ses besoins ne peuvent plus être modifiés.');
    })->with([
        'modification' => ['PATCH', '', ['tolerance_pourcent' => 20]],
        'suppression' => ['DELETE', '', []],
        'stock' => ['PUT', '/stock', ['stock' => [['legume_id' => '{legume}', 'quantite' => '99']]]],
        'besoins' => ['PUT', '/besoins', ['besoins' => [['type_panier_id' => '{type}', 'nombre_paniers' => 99]]]],
    ]);

    it('ne change rien en base', function () {
        $this->appelApi('PUT', "/periodes/{$this->decembre->id}/stock", $this->equipe, [
            'stock' => [['legume_id' => $this->carottes->id, 'quantite' => '99']],
        ])->assertConflict();

        ($this->sansFiltre)(function () {
            expect(LigneStock::where('periode_id', $this->decembre->id)->value('quantite'))->toBe('10.000')
                ->and(Periode::find($this->decembre->id))->not->toBeNull();
        });
    });

    it('vérifie la permission avant le blocage (403 et non 409)', function () {
        $this->appelApi('PATCH', "/periodes/{$this->decembre->id}", $this->insertion, ['tolerance_pourcent' => 20])
            ->assertForbidden();
    });

    it('reste lisible', function () {
        $this->appelApi('GET', "/periodes/{$this->decembre->id}/stock", $this->insertion)
            ->assertOk()
            ->assertJsonPath('est_validee', true);
    });
});
