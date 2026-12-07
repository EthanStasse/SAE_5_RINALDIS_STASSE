<?php

/*
 * ENF-SEC-07 : limitation de débit de POST /api/v1/mesures,
 * 60 requêtes par minute et par boîtier.
 */

use App\Models\Boitier;
use App\Models\Serre;
use App\Models\Structure;
use App\Support\StructureCourante;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-16T12:00:00Z'));

    // Deux boîtiers dans la même serre : comme derrière une même passerelle.
    [$this->jetonNord, $this->jetonSud] = app(StructureCourante::class)->sansFiltre(function () {
        $jardin = Structure::factory()->create();
        $serre = Serre::factory()->create(['structure_id' => $jardin->id]);
        [, $jetonNord] = Boitier::creerPour($serre, 'Boîtier nord');
        [, $jetonSud] = Boitier::creerPour($serre, 'Boîtier sud');

        return [$jetonNord, $jetonSud];
    });

    // Envoie une mesure valide avec le jeton donné.
    $this->envoyer = fn (string $jeton) => $this->withToken($jeton)->postJson('/api/v1/mesures', [
        'uuid' => (string) Str::uuid(),
        'mesure_le' => '2026-11-16T11:55:00Z',
        'temperature' => 21.4,
        'humidite' => 55.2,
        'luminosite' => 340.0,
    ]);

    // Consomme tout le quota d'un boîtier.
    $this->epuiser = function (string $jeton): void {
        for ($i = 0; $i < 60; $i++) {
            ($this->envoyer)($jeton)->assertCreated();
        }
    };
});

describe('limitation de débit des mesures (ENF-SEC-07)', function () {
    it('répond 429 avec Retry-After à la 61e mesure de la minute', function () {
        ($this->epuiser)($this->jetonNord);

        ($this->envoyer)($this->jetonNord)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonStructure(['message']);

        // La mesure refusée n'est pas enregistrée.
        expect(DB::table('mesures')->count())->toBe(60);
    });

    it('limite chaque boîtier séparément, même derrière la même passerelle', function () {
        ($this->epuiser)($this->jetonNord);

        ($this->envoyer)($this->jetonNord)->assertTooManyRequests();
        ($this->envoyer)($this->jetonSud)->assertCreated();
    });

    it('accepte de nouveau les mesures une minute plus tard', function () {
        ($this->epuiser)($this->jetonNord);
        ($this->envoyer)($this->jetonNord)->assertTooManyRequests();

        $this->travel(61)->seconds();

        ($this->envoyer)($this->jetonNord)->assertCreated();
    });

    it('refuse toujours un jeton invalide par 401, sans entamer le quota d’un boîtier', function () {
        for ($i = 0; $i < 70; $i++) {
            ($this->envoyer)('jeton-inconnu')->assertUnauthorized();
        }

        ($this->envoyer)($this->jetonNord)->assertCreated();
    });
});
