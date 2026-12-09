<?php

/*
 * API utilisateurs : alertes des serres (EF-C-11), en lecture seule.
 */

use App\Enums\Grandeur;
use App\Models\Structure;
use Database\Seeders\RolesEtPermissionsSeeder;
use Tests\Support\AppelsApi;
use Tests\Support\DonneesSerres;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create();
    $this->b = Structure::factory()->create();

    $this->serreA = DonneesSerres::serre($this->a);
    $this->autreSerreA = DonneesSerres::serre($this->a);
    $serreB = DonneesSerres::serre($this->b);
    [$boitier] = DonneesSerres::boitier($this->serreA, 'Boîtier nord');

    $this->ouverte = DonneesSerres::alerteSeuil($this->serreA, Grandeur::Temperature, '2026-12-03T10:00:00Z');
    $this->fermee = DonneesSerres::alerteSeuil($this->serreA, Grandeur::Humidite, '2026-12-01T10:00:00Z', '2026-12-01T12:00:00Z');
    $this->muet = DonneesSerres::alerteCapteurMuet($boitier, '2026-12-02T10:00:00Z');
    $this->autreSerre = DonneesSerres::alerteSeuil($this->autreSerreA, Grandeur::Luminosite, '2026-11-30T10:00:00Z');
    $this->alerteB = DonneesSerres::alerteSeuil($serreB, Grandeur::Temperature, '2026-12-03T11:00:00Z');

    $this->benevole = $this->jetonPour(compteDans($this->a, 'benevole'));
    $this->adherent = $this->jetonPour(compteDans($this->a, 'adherent'));
});

it('refuse sans jeton', function (string $uri) {
    $this->appelApi('GET', $uri)->assertUnauthorized();
})->with(['/alertes', '/alertes/1']);

describe('lecture', function () {
    it('liste les alertes du Jardin, les plus récentes en premier', function () {
        $this->appelApi('GET', '/alertes', $this->benevole)
            ->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.id', $this->ouverte->id)
            ->assertJsonPath('data.0.type', 'seuil')
            ->assertJsonPath('data.0.grandeur', 'temperature')
            ->assertJsonPath('data.0.ouverte', true)
            ->assertJsonPath('data.1.id', $this->muet->id)
            ->assertJsonPath('data.1.type', 'capteur_muet')
            ->assertJsonPath('data.1.type_libelle', 'Capteur muet')
            ->assertJsonPath('data.2.id', $this->fermee->id)
            ->assertJsonPath('data.2.fin_le', '2026-12-01T12:00:00+00:00')
            ->assertJsonMissing(['id' => $this->alerteB->id]);
    });

    it('filtre par état, serre, type et période', function (string $requete, array $ids) {
        $attendus = array_map(fn (string $nom) => $this->{$nom}->id, $ids);

        $reponse = $this->appelApi('GET', '/alertes'.str_replace('{autre}', (string) $this->autreSerreA->id, $requete), $this->benevole)
            ->assertOk();

        expect(array_column($reponse->json('data'), 'id'))->toBe($attendus);
    })->with([
        'ouvertes' => ['?etat=ouvertes', ['ouverte', 'muet', 'autreSerre']],
        'fermées' => ['?etat=fermees', ['fermee']],
        'serre' => ['?serre_id={autre}', ['autreSerre']],
        'type' => ['?type=capteur_muet', ['muet']],
        'période' => ['?du=2026-12-01&au=2026-12-02', ['muet', 'fermee']],
    ]);

    it('pagine', function () {
        $this->appelApi('GET', '/alertes?par_page=3&page=2', $this->benevole)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->autreSerre->id);
    });

    it('refuse un filtre invalide', function (string $requete, string $champ) {
        $this->appelApi('GET', '/alertes'.$requete, $this->benevole)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);
    })->with([
        ['?etat=toutes', 'etat'],
        ['?type=incendie', 'type'],
        ['?du=demain', 'du'],
        ['?par_page=201', 'par_page'],
    ]);

    it('montre une alerte du Jardin', function () {
        $this->appelApi('GET', "/alertes/{$this->fermee->id}", $this->benevole)
            ->assertOk()
            ->assertJsonPath('data.id', $this->fermee->id)
            ->assertJsonPath('data.ouverte', false);
    });

    it("répond 404 pour une alerte d'un autre Jardin", function () {
        $this->appelApi('GET', "/alertes/{$this->alerteB->id}", $this->benevole)->assertNotFound();
    });

    it('refuse la lecture sans voir-serres', function () {
        $this->appelApi('GET', '/alertes', $this->adherent)->assertForbidden();
        $this->appelApi('GET', "/alertes/{$this->ouverte->id}", $this->adherent)->assertForbidden();
    });
});

it('est en lecture seule (405)', function (string $methode, string $uri) {
    $this->appelApi($methode, str_replace('{id}', (string) $this->ouverte->id, $uri), $this->benevole)
        ->assertMethodNotAllowed();
})->with([
    ['POST', '/alertes'],
    ['PUT', '/alertes/{id}'],
    ['PATCH', '/alertes/{id}'],
    ['DELETE', '/alertes/{id}'],
]);
