<?php

/*
 * API utilisateurs : mesures d'une serre. Lecture filtrée et paginée
 * (« voir-serres »), suppression réservée aux administrateurs. Une mesure
 * n'est jamais créée ni modifiée par un utilisateur.
 */

use App\Models\Mesure;
use App\Models\Structure;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Support\Str;
use Tests\Support\AppelsApi;
use Tests\Support\DonneesSerres;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create();
    $this->b = Structure::factory()->create();

    $this->serreA = DonneesSerres::serre($this->a);
    $this->autreSerreA = DonneesSerres::serre($this->a);
    $this->serreB = DonneesSerres::serre($this->b);

    [$this->nord] = DonneesSerres::boitier($this->serreA, 'Boîtier nord');
    [$this->sud] = DonneesSerres::boitier($this->serreA, 'Boîtier sud');
    [$boitierAutre] = DonneesSerres::boitier($this->autreSerreA, 'Boîtier abri');
    [$boitierB] = DonneesSerres::boitier($this->serreB, 'Boîtier B');

    $this->m1 = DonneesSerres::mesure($this->nord, '2026-12-01T08:00:00Z', ['temperature' => 18.5, 'humidite' => 60.0]);
    $this->m2 = DonneesSerres::mesure($this->sud, '2026-12-01T09:00:00Z', ['luminosite' => 1200.0]);
    $this->m3 = DonneesSerres::mesure($this->nord, '2026-12-02T08:00:00Z', ['temperature' => 21.0]);
    $this->mesureAutreSerre = DonneesSerres::mesure($boitierAutre, '2026-12-01T08:30:00Z');
    $this->mesureB = DonneesSerres::mesure($boitierB, '2026-12-01T08:30:00Z');

    $this->admin = $this->jetonPour(compteDans($this->a, 'admin-structure'));
    $this->equipe = $this->jetonPour(compteDans($this->a, 'equipe'));
    $this->adherent = $this->jetonPour(compteDans($this->a, 'adherent'));

    $this->url = "/serres/{$this->serreA->id}/mesures";
    $this->existe = fn (Mesure $mesure): bool => app(StructureCourante::class)
        ->sansFiltre(fn () => Mesure::query()->whereKey($mesure->id)->exists());
});

it('refuse sans jeton', function (string $methode, string $suffixe) {
    $this->appelApi($methode, $this->url.$suffixe)->assertUnauthorized();
})->with([['GET', ''], ['DELETE', '/1']]);

describe('lecture', function () {
    it('liste les mesures de la serre, les plus récentes en premier', function () {
        $this->appelApi('GET', $this->url, $this->equipe)
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 100)
            ->assertJsonPath('data.0.id', $this->m3->id)
            ->assertJsonPath('data.0.mesure_le', '2026-12-02T08:00:00+00:00')
            ->assertJsonPath('data.0.temperature', 21)
            ->assertJsonPath('data.0.humidite', null)
            ->assertJsonPath('data.1.id', $this->m2->id)
            ->assertJsonPath('data.1.luminosite', 1200)
            ->assertJsonPath('data.2.id', $this->m1->id)
            ->assertJsonPath('data.2.boitier_id', $this->nord->id);
    });

    it('filtre par période, par boîtier et trie dans les deux sens', function () {
        $this->appelApi('GET', $this->url.'?du=2026-12-01&au=2026-12-01', $this->equipe)
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->appelApi('GET', $this->url.'?du=2026-12-01T08:30:00Z', $this->equipe)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.1.id', $this->m2->id);

        $this->appelApi('GET', "{$this->url}?boitier_id={$this->nord->id}&ordre=asc", $this->equipe)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $this->m1->id)
            ->assertJsonPath('data.1.id', $this->m3->id);
    });

    it('pagine', function () {
        $this->appelApi('GET', $this->url.'?par_page=2&page=2', $this->equipe)
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->m1->id);
    });

    it("n'affiche pas les mesures d'une autre serre, même avec son boîtier en filtre", function () {
        $reponse = $this->appelApi('GET', "{$this->url}?boitier_id={$this->mesureAutreSerre->boitier_id}", $this->equipe)
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        expect($reponse->json('data'))->toBe([]);
    });

    it('refuse un filtre invalide', function (string $requete, string $champ) {
        $this->appelApi('GET', $this->url.$requete, $this->equipe)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($champ);
    })->with([
        ['?du=hier', 'du'],
        ['?du=2026-12-02&au=2026-12-01', 'au'],
        ['?boitier_id=abc', 'boitier_id'],
        ['?ordre=aleatoire', 'ordre'],
        ['?par_page=501', 'par_page'],
        ['?par_page=0', 'par_page'],
    ]);

    it('refuse la lecture sans voir-serres', function () {
        $this->appelApi('GET', $this->url, $this->adherent)->assertForbidden();
    });

    it("répond 404 pour une serre d'un autre Jardin", function () {
        $this->appelApi('GET', "/serres/{$this->serreB->id}/mesures", $this->equipe)->assertNotFound();
    });
});

describe('suppression', function () {
    it("est permise à l'administrateur du Jardin", function () {
        $this->appelApi('DELETE', "{$this->url}/{$this->m1->id}", $this->admin)->assertNoContent();

        expect(($this->existe)($this->m1))->toBeFalse()
            ->and(($this->existe)($this->m2))->toBeTrue();
    });

    it("est refusée à l'équipe", function () {
        $this->appelApi('DELETE', "{$this->url}/{$this->m1->id}", $this->equipe)->assertForbidden();

        expect(($this->existe)($this->m1))->toBeTrue();
    });

    it("répond 404 pour une mesure d'une autre serre ou d'un autre Jardin", function () {
        $this->appelApi('DELETE', "{$this->url}/{$this->mesureAutreSerre->id}", $this->admin)->assertNotFound();
        $this->appelApi('DELETE', "{$this->url}/{$this->mesureB->id}", $this->admin)->assertNotFound();
        $this->appelApi('DELETE', "/serres/{$this->serreB->id}/mesures/{$this->mesureB->id}", $this->admin)->assertNotFound();

        expect(($this->existe)($this->mesureAutreSerre))->toBeTrue()
            ->and(($this->existe)($this->mesureB))->toBeTrue();
    });
});

describe('une mesure ne se crée ni ne se modifie par un utilisateur', function () {
    it("n'a pas de route de modification (405)", function (string $methode) {
        $this->appelApi($methode, "{$this->url}/{$this->m1->id}", $this->admin, ['temperature' => 99])
            ->assertMethodNotAllowed();

        expect(app(StructureCourante::class)->sansFiltre(fn () => $this->m1->fresh()->temperature))->toBe(18.5);
    })->with(['PUT', 'PATCH']);

    it("n'a pas de route de création dans la serre (405)", function () {
        $this->appelApi('POST', $this->url, $this->admin, ['temperature' => 20])->assertMethodNotAllowed();
    });

    it('refuse le jeton utilisateur sur la route des boîtiers (401)', function () {
        $this->appelApi('POST', '/mesures', $this->admin, [
            'uuid' => (string) Str::uuid(),
            'mesure_le' => now()->subMinute()->toIso8601String(),
            'temperature' => 20,
        ])->assertUnauthorized();

        expect(app(StructureCourante::class)->sansFiltre(fn () => Mesure::count()))->toBe(5);
    });
});
