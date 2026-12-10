<?php

/*
 * API utilisateurs : journal des connexions (EF-D-11), « voir-audit ».
 * Lecture seule ; même portée que la page du site.
 */

use App\Models\JournalConnexion;
use App\Models\Structure;
use App\Models\User;
use Database\Seeders\RolesEtPermissionsSeeder;
use Tests\Support\AppelsApi;

uses(AppelsApi::class);

/** Écrit une ligne du journal à cette date (UTC). */
function ligneJournalApi(?User $compte, string $evenement, string $date, string $ip = '203.0.113.9'): JournalConnexion
{
    $ligne = new JournalConnexion;
    $ligne->forceFill([
        'user_id' => $compte?->id,
        'evenement' => $evenement,
        'ip' => $ip,
        'created_at' => $date,
    ])->save();

    return $ligne;
}

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create();
    $this->b = Structure::factory()->create();

    $this->compteAdmin = compteDans($this->a, 'admin-structure');
    $this->admin = $this->jetonPour($this->compteAdmin);
    $this->reseau = $this->jetonPour(compteDans($this->a, 'admin-reseau'));
    $this->membreA = compteDans($this->a, 'adherent');
    $this->membreB = compteDans($this->b, 'adherent');

    $this->reussie = ligneJournalApi($this->membreA, JournalConnexion::REUSSIE, '2026-12-01 10:00:00');
    $this->echouee = ligneJournalApi($this->membreA, JournalConnexion::ECHOUEE, '2026-12-02 10:00:00', '198.51.100.7');
    $this->blocage = ligneJournalApi($this->compteAdmin, JournalConnexion::BLOCAGE, '2026-12-03 23:30:00');
    $this->ligneB = ligneJournalApi($this->membreB, JournalConnexion::REUSSIE, '2026-12-04 10:00:00');
    $this->inconnue = ligneJournalApi(null, JournalConnexion::ECHOUEE, '2026-12-05 10:00:00');
});

describe('accès', function () {
    it('refuse la lecture sans jeton', function () {
        $this->appelApi('GET', '/journal-connexions')->assertUnauthorized();
        $this->appelApi('GET', "/journal-connexions/{$this->reussie->id}")->assertUnauthorized();
    });

    it('refuse la lecture sans la permission voir-audit', function (string $role) {
        $jeton = $this->jetonPour(compteDans($this->a, $role));

        $this->appelApi('GET', '/journal-connexions', $jeton)->assertForbidden();
        $this->appelApi('GET', "/journal-connexions/{$this->reussie->id}", $jeton)->assertForbidden();
    })->with(['equipe', 'insertion', 'benevole', 'adherent']);

    it("n'a aucune route d'écriture, même pour l'administrateur du réseau", function (string $methode, bool $surUneLigne) {
        $uri = '/journal-connexions'.($surUneLigne ? "/{$this->reussie->id}" : '');

        $this->appelApi($methode, $uri, $this->reseau, ['evenement' => JournalConnexion::ECHOUEE])
            ->assertMethodNotAllowed()
            ->assertHeader('Content-Type', 'application/json');

        expect(JournalConnexion::query()->count())->toBe(5)
            ->and($this->reussie->fresh()->evenement)->toBe(JournalConnexion::REUSSIE);
    })->with([
        ['POST', false],
        ['DELETE', false],
        ['POST', true],
        ['PUT', true],
        ['PATCH', true],
        ['DELETE', true],
    ]);
});

describe('portée', function () {
    it("montre à l'administrateur du Jardin les comptes de son Jardin, du plus récent au plus ancien", function () {
        $reponse = $this->appelApi('GET', '/journal-connexions', $this->admin)->assertOk();

        expect($reponse->json('data.*.id'))->toBe([$this->blocage->id, $this->echouee->id, $this->reussie->id]);
    });

    it("montre tout à l'administrateur du réseau, y compris les adresses inconnues", function () {
        $reponse = $this->appelApi('GET', '/journal-connexions', $this->reseau)
            ->assertOk()
            ->assertJsonPath('data.0.compte', null);

        expect($reponse->json('data.*.id'))->toBe([
            $this->inconnue->id, $this->ligneB->id, $this->blocage->id, $this->echouee->id, $this->reussie->id,
        ]);
    });

    it('suit le Jardin choisi par X-Structure-Id', function () {
        setPermissionsTeamId($this->b->id);
        $this->compteAdmin->unsetRelation('roles')->assignRole('admin-structure');
        setPermissionsTeamId(null);

        $reponse = $this->appelApi('GET', '/journal-connexions', $this->admin, structureId: $this->b->id)->assertOk();

        // Le compte admin a maintenant un rôle dans B : son blocage y est visible aussi.
        expect($reponse->json('data.*.id'))->toBe([$this->ligneB->id, $this->blocage->id]);
    });

    it('montre une ligne, sans autre donnée du compte que son nom et son adresse', function () {
        $this->appelApi('GET', "/journal-connexions/{$this->reussie->id}", $this->admin)
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $this->reussie->id,
                'evenement' => 'connexion_reussie',
                'evenement_libelle' => 'Connexion réussie',
                'ip' => '203.0.113.9',
                'date' => '2026-12-01T10:00:00+00:00',
                'compte' => [
                    'id' => $this->membreA->id,
                    'nom' => $this->membreA->name,
                    'email' => $this->membreA->email,
                ],
            ]]);
    });

    it("répond 404 pour une ligne d'un autre Jardin, d'une adresse inconnue ou qui n'existe pas", function () {
        foreach ([$this->ligneB->id, $this->inconnue->id, 999999, 'abc'] as $id) {
            $this->appelApi('GET', "/journal-connexions/{$id}", $this->admin)->assertNotFound();
        }

        $this->appelApi('GET', "/journal-connexions/{$this->ligneB->id}", $this->reseau)->assertOk();
        $this->appelApi('GET', "/journal-connexions/{$this->inconnue->id}", $this->reseau)->assertOk();
    });
});

describe('filtres et pagination', function () {
    it('filtre par événement, par compte et par adresse IP', function () {
        $ids = fn (string $filtre): array => $this->appelApi('GET', "/journal-connexions?{$filtre}", $this->admin)
            ->assertOk()->json('data.*.id');

        expect($ids('evenement=compte_bloque'))->toBe([$this->blocage->id])
            ->and($ids("compte_id={$this->membreA->id}"))->toBe([$this->echouee->id, $this->reussie->id])
            ->and($ids('ip=198.51.100.7'))->toBe([$this->echouee->id])
            ->and($ids("compte_id={$this->membreA->id}&evenement=connexion_reussie"))->toBe([$this->reussie->id]);
    });

    it('ne contourne pas la portée du Jardin avec le filtre compte_id', function () {
        $this->appelApi('GET', "/journal-connexions?compte_id={$this->membreB->id}", $this->admin)
            ->assertOk()
            ->assertJsonCount(0, 'data');
    });

    it('filtre par dates, la date de fin couvrant toute la journée', function () {
        $reponse = $this->appelApi('GET', '/journal-connexions?du=2026-12-02&au=2026-12-03', $this->admin)->assertOk();

        expect($reponse->json('data.*.id'))->toBe([$this->blocage->id, $this->echouee->id]);
    });

    it('tient compte du décalage horaire des dates envoyées', function () {
        // La connexion a eu lieu à 10:00 UTC, soit 12:00 à +02:00.
        $total = fn (string $du, string $au): int => $this->appelApi(
            'GET',
            '/journal-connexions?'.http_build_query(['du' => $du, 'au' => $au]),
            $this->admin,
        )->assertOk()->json('meta.total');

        expect($total('2026-12-01T11:30:00+02:00', '2026-12-01T12:30:00+02:00'))->toBe(1)
            ->and($total('2026-12-01T09:30:00+02:00', '2026-12-01T10:30:00+02:00'))->toBe(0);
    });

    it('pagine en gardant les filtres dans les liens', function () {
        $reponse = $this->appelApi('GET', '/journal-connexions?par_page=1&page=2&evenement=connexion_reussie', $this->reseau)
            ->assertOk()
            ->assertJsonPath('data.0.id', $this->reussie->id)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 1);

        expect($reponse->json('links.prev'))->toContain('evenement=connexion_reussie')->toContain('par_page=1');
    });

    it('donne 50 lignes par page par défaut', function () {
        $this->appelApi('GET', '/journal-connexions', $this->admin)->assertJsonPath('meta.per_page', 50);
    });

    it('refuse un filtre invalide', function (string $filtre, string $champ) {
        $this->appelApi('GET', "/journal-connexions?{$filtre}", $this->admin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);
    })->with([
        ['evenement=piratage', 'evenement'],
        ['compte_id=abc', 'compte_id'],
        ['ip=999.1.1.1', 'ip'],
        ['du=pas-une-date', 'du'],
        ['du=2026-12-05&au=2026-12-01', 'au'],
        ['par_page=201', 'par_page'],
        ['par_page=0', 'par_page'],
    ]);
});
