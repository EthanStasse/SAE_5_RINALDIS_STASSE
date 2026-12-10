<?php

/*
 * API utilisateurs : les filtres « du » et « au » des mesures et des alertes
 * tiennent compte du décalage horaire envoyé (les dates sont en UTC en base).
 */

use App\Enums\Grandeur;
use App\Models\Structure;
use Database\Seeders\RolesEtPermissionsSeeder;
use Tests\Support\AppelsApi;
use Tests\Support\DonneesSerres;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $jardin = Structure::factory()->create();
    $this->serre = DonneesSerres::serre($jardin);
    [$boitier] = DonneesSerres::boitier($this->serre, 'Boîtier 1');

    // 10:00 UTC, soit 12:00 à +02:00.
    DonneesSerres::mesure($boitier, '2026-12-01T10:00:00Z');
    DonneesSerres::alerteSeuil($this->serre, Grandeur::Temperature, '2026-12-01T10:00:00Z');

    $this->jeton = $this->jetonPour(compteDans($jardin, 'equipe'));
});

it('convertit les dates des filtres en UTC', function (string $uri, array $filtres, int $total) {
    $uri = str_replace('{serre}', (string) $this->serre->id, $uri);

    $this->appelApi('GET', $uri.'?'.http_build_query($filtres), $this->jeton)
        ->assertOk()
        ->assertJsonPath('meta.total', $total);
})->with([
    'mesures' => ['/serres/{serre}/mesures'],
    'alertes' => ['/alertes'],
])->with([
    'du, avant' => [['du' => '2026-12-01T11:30:00+02:00'], 1],
    'du, après' => [['du' => '2026-12-01T12:30:00+02:00'], 0],
    'au, avant' => [['au' => '2026-12-01T11:30:00+02:00'], 0],
    'au, après' => [['au' => '2026-12-01T12:30:00+02:00'], 1],
    'décalage négatif' => [['du' => '2026-12-01T04:30:00-05:00', 'au' => '2026-12-01T05:30:00-05:00'], 1],
]);
