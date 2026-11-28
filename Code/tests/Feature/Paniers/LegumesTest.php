<?php

use App\Exceptions\StructureNonAutoriseeException;
use App\Models\Legume;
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
function insererLegumeBrut(Structure $structure, array $valeurs = []): void
{
    DB::table('legumes')->insert(array_merge([
        'structure_id' => $structure->id,
        'nom' => 'Carottes',
        'unite' => 'kg',
        'prix_unitaire' => '1.80',
        'pas' => '0.100',
        'created_at' => now(),
        'updated_at' => now(),
    ], $valeurs));
}

describe('légumes (EF-A-01)', function () {
    it('crée un légume dans le Jardin courant', function () {
        $this->courante->definir($this->a->id);

        $legume = Legume::create([
            'nom' => 'Carottes',
            'unite' => 'kg',
            'prix_unitaire' => '1.80',
            'pas' => '0.100',
        ]);

        expect($legume->structure_id)->toBe($this->a->id)
            ->and($legume->prix_unitaire)->toBe('1.80')
            ->and($legume->pas)->toBe('0.100');
    });

    it('refuse en base un prix nul', function () {
        expect(fn () => insererLegumeBrut($this->a, ['prix_unitaire' => '0']))
            ->toThrow(QueryException::class, 'violates check constraint');
    });

    it('refuse en base un pas de distribution nul', function () {
        expect(fn () => insererLegumeBrut($this->a, ['pas' => '0']))
            ->toThrow(QueryException::class, 'violates check constraint');
    });

    it('refuse en base deux légumes de même nom dans un Jardin', function () {
        insererLegumeBrut($this->a);

        expect(fn () => insererLegumeBrut($this->a))
            ->toThrow(QueryException::class, 'violates unique constraint');
    });

    it('accepte le même nom de légume dans deux Jardins', function () {
        insererLegumeBrut($this->a);
        insererLegumeBrut($this->b);

        expect(DB::table('legumes')->count())->toBe(2);
    });
});

describe('isolation des légumes', function () {
    beforeEach(function () {
        $this->legumeB = $this->courante->sansFiltre(fn () => Legume::factory()->create([
            'structure_id' => $this->b->id,
            'nom' => 'Poireaux',
        ]));
    });

    it('ne renvoie que les légumes du Jardin courant', function () {
        $this->courante->definir($this->a->id);
        Legume::create([
            'nom' => 'Carottes',
            'unite' => 'kg',
            'prix_unitaire' => '1.80',
            'pas' => '0.100',
        ]);

        expect(Legume::pluck('nom')->all())->toBe(['Carottes']);
    });

    it("ne trouve pas un légume d'un autre Jardin par son identifiant", function () {
        $this->courante->definir($this->a->id);

        expect(Legume::find($this->legumeB->id))->toBeNull();
    });

    it('refuse de créer un légume dans un autre Jardin', function () {
        $this->courante->definir($this->a->id);

        expect(fn () => Legume::create([
            'structure_id' => $this->b->id,
            'nom' => 'Intrus',
            'unite' => 'kg',
            'prix_unitaire' => '1.00',
            'pas' => '1.000',
        ]))->toThrow(StructureNonAutoriseeException::class);
    });
});
