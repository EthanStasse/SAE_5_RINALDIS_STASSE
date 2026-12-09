<?php

/*
 * API utilisateurs : seuils d'une serre (EF-C-08).
 * Lecture « voir-serres », modification « gerer-seuils ».
 */

use App\Enums\Grandeur;
use App\Models\Seuil;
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
    $this->serreA = DonneesSerres::serre($this->a);
    $this->serreB = DonneesSerres::serre($this->b);

    app(StructureCourante::class)->sansFiltre(function () {
        $seuil = new Seuil(['grandeur' => Grandeur::Humidite, 'minimum' => 40, 'maximum' => 80]);
        $seuil->structure_id = $this->a->id;
        $seuil->serre_id = $this->serreA->id;
        $seuil->save();
    });

    $this->equipe = $this->jetonPour(compteDans($this->a, 'equipe'));
    $this->insertion = $this->jetonPour(compteDans($this->a, 'insertion'));
    $this->adherent = $this->jetonPour(compteDans($this->a, 'adherent'));

    $this->url = "/serres/{$this->serreA->id}/seuils";
});

/** Seuils de la serre en base : [grandeur => [minimum, maximum]]. */
function seuilsApiEnBase(int $serreId): array
{
    return app(StructureCourante::class)->sansFiltre(fn () => Seuil::query()
        ->where('serre_id', $serreId)
        ->get()
        ->mapWithKeys(fn (Seuil $seuil) => [$seuil->grandeur->value => [$seuil->minimum, $seuil->maximum]])
        ->sortKeys()
        ->all());
}

it('refuse sans jeton', function (string $methode) {
    $this->appelApi($methode, $this->url)->assertUnauthorized();
})->with(['GET', 'PUT']);

describe('lecture', function () {
    it('donne les trois grandeurs, avec leurs bornes', function () {
        $this->appelApi('GET', $this->url, $this->insertion)
            ->assertOk()
            ->assertJsonPath('serre_id', $this->serreA->id)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.grandeur', 'temperature')
            ->assertJsonPath('data.0.minimum', null)
            ->assertJsonPath('data.1.grandeur', 'humidite')
            ->assertJsonPath('data.1.unite', '%')
            ->assertJsonPath('data.1.minimum', 40)
            ->assertJsonPath('data.1.maximum', 80);
    });

    it('refuse la lecture sans voir-serres', function () {
        $this->appelApi('GET', $this->url, $this->adherent)->assertForbidden();
    });

    it("répond 404 pour une serre d'un autre Jardin", function () {
        $this->appelApi('GET', "/serres/{$this->serreB->id}/seuils", $this->equipe)->assertNotFound();
    });
});

describe('modification', function () {
    it('crée, modifie et supprime les seuils comme le site', function () {
        $this->appelApi('PUT', $this->url, $this->equipe, [
            'temperature' => ['minimum' => '5,5', 'maximum' => 30],
            'humidite' => ['minimum' => null, 'maximum' => ''],
            'luminosite' => ['minimum' => null, 'maximum' => 50000],
        ])->assertOk()
            ->assertJsonPath('data.0.minimum', 5.5)
            ->assertJsonPath('data.0.maximum', 30)
            ->assertJsonPath('data.1.minimum', null)
            ->assertJsonPath('data.2.maximum', 50000);

        expect(seuilsApiEnBase($this->serreA->id))->toBe([
            'luminosite' => [null, 50000.0],
            'temperature' => [5.5, 30.0],
        ]);
    });

    it("supprime le seuil d'une grandeur absente du corps", function () {
        $this->appelApi('PUT', $this->url, $this->equipe, ['temperature' => ['minimum' => 5]])->assertOk();

        expect(seuilsApiEnBase($this->serreA->id))->toBe(['temperature' => [5.0, null]]);
    });

    it('refuse une valeur invalide sans rien modifier', function (array $donnees, string $champ) {
        $this->appelApi('PUT', $this->url, $this->equipe, $donnees)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);

        expect(seuilsApiEnBase($this->serreA->id))->toBe(['humidite' => [40.0, 80.0]]);
    })->with([
        'hors plage du capteur' => [['temperature' => ['maximum' => 120]], 'temperature.maximum'],
        'pas un nombre' => [['humidite' => ['minimum' => 'beaucoup']], 'humidite.minimum'],
        'pas un objet' => [['luminosite' => 'fort'], 'luminosite'],
        'champ inconnu' => [['temperature' => ['moyenne' => 20]], 'temperature'],
        'minimum égal au maximum' => [['temperature' => ['minimum' => 20, 'maximum' => 20]], 'temperature.maximum'],
    ]);

    it('donne les messages du site', function () {
        $this->appelApi('PUT', $this->url, $this->equipe, [
            'humidite' => ['minimum' => 150],
        ])->assertJsonPath('errors', ['humidite.minimum' => ['Le minimum doit être compris entre 0 et 100 %.']]);

        $this->appelApi('PUT', $this->url, $this->equipe, [
            'humidite' => ['minimum' => 80, 'maximum' => 40],
        ])->assertJsonPath('errors', ['humidite.maximum' => ["Le maximum doit être supérieur au minimum (Humidité de l'air)."]]);
    });

    it('refuse la modification sans gerer-seuils', function () {
        $this->appelApi('PUT', $this->url, $this->insertion, ['temperature' => ['minimum' => 5]])->assertForbidden();

        expect(seuilsApiEnBase($this->serreA->id))->toBe(['humidite' => [40.0, 80.0]]);
    });

    it("répond 404 pour une serre d'un autre Jardin", function () {
        $this->appelApi('PUT', "/serres/{$this->serreB->id}/seuils", $this->equipe, ['temperature' => ['minimum' => 5]])
            ->assertNotFound();

        expect(seuilsApiEnBase($this->serreB->id))->toBe([]);
    });
});
