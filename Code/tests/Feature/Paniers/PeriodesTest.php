<?php

use App\Exceptions\StructureNonAutoriseeException;
use App\Models\Periode;
use App\Models\Structure;
use App\Support\StructureCourante;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->courante = app(StructureCourante::class);

    [$this->a, $this->b] = $this->courante->sansFiltre(fn () => [
        Structure::factory()->create(['nom_commercial' => 'Jardin A']),
        Structure::factory()->create(['nom_commercial' => 'Jardin B']),
    ]);
});

/**
 * @param  array<string, mixed>  $valeurs
 */
function insererPeriodeBrute(Structure $structure, array $valeurs = []): void
{
    DB::table('periodes')->insert(array_merge([
        'structure_id' => $structure->id,
        'type' => 'mois',
        'debut' => '2026-12-01',
        'fin' => '2026-12-31',
        'tolerance_pourcent' => '10.00',
        'created_at' => now(),
        'updated_at' => now(),
    ], $valeurs));
}

describe('périodes (EF-A-03, EF-A-07)', function () {
    it('crée une période dans le Jardin courant avec une tolérance par défaut', function () {
        $this->courante->definir($this->a->id);

        $periode = Periode::create([
            'type' => 'mois',
            'debut' => '2026-12-01',
            'fin' => '2026-12-31',
        ]);

        expect($periode->structure_id)->toBe($this->a->id)
            ->and($periode->type)->toBe('mois')
            ->and($periode->tolerance_pourcent)->toBe('10.00');
    });

    it('refuse en base une fin avant le début', function () {
        expect(fn () => insererPeriodeBrute($this->a, [
            'debut' => '2026-12-31',
            'fin' => '2026-12-01',
        ]))->toThrow(QueryException::class, 'violates check constraint');
    });

    it('refuse en base un type autre que semaine ou mois', function () {
        expect(fn () => insererPeriodeBrute($this->a, ['type' => 'jour']))
            ->toThrow(QueryException::class, 'violates check constraint');
    });

    it('refuse en base une tolérance négative', function () {
        expect(fn () => insererPeriodeBrute($this->a, ['tolerance_pourcent' => '-0.01']))
            ->toThrow(QueryException::class, 'violates check constraint');
    });

    it('refuse en base une tolérance supérieure à 100', function () {
        expect(fn () => insererPeriodeBrute($this->a, ['tolerance_pourcent' => '100.01']))
            ->toThrow(QueryException::class, 'violates check constraint');
    });

    it('refuse en base deux périodes du même type qui commencent le même jour dans un Jardin', function () {
        insererPeriodeBrute($this->a);

        expect(fn () => insererPeriodeBrute($this->a))
            ->toThrow(QueryException::class);
    });

    it('autorise deux périodes du même type avec des dates de début différentes dans un Jardin', function () {
        insererPeriodeBrute($this->a);
        insererPeriodeBrute($this->a, [
            'debut' => '2027-01-01',
            'fin' => '2027-01-31',
        ]);

        expect(DB::table('periodes')->count())->toBe(2);
    });
});

describe('isolation des périodes', function () {
    beforeEach(function () {
        $this->periodeB = $this->courante->sansFiltre(fn () => Periode::factory()->create([
            'structure_id' => $this->b->id,
        ]));
    });

    it('ne renvoie que les périodes du Jardin courant', function () {
        $this->courante->definir($this->a->id);
        Periode::create([
            'type' => 'mois',
            'debut' => '2026-12-01',
            'fin' => '2026-12-31',
        ]);

        expect(Periode::pluck('type')->all())->toBe(['mois']);
    });

    it("ne trouve pas une période d'un autre Jardin par son identifiant", function () {
        $this->courante->definir($this->a->id);

        expect(Periode::find($this->periodeB->id))->toBeNull();
    });

    it('refuse de créer une période dans un autre Jardin', function () {
        $this->courante->definir($this->a->id);

        expect(fn () => Periode::create([
            'structure_id' => $this->b->id,
            'type' => 'mois',
            'debut' => '2026-12-01',
            'fin' => '2026-12-31',
        ]))->toThrow(StructureNonAutoriseeException::class);
    });
});
