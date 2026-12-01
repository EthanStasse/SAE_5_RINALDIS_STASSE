<?php

use App\Exceptions\StructureNonAutoriseeException;
use App\Models\Structure;
use App\Models\TypePanier;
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
function insererTypePanierBrut(Structure $structure, array $valeurs = []): void
{
    DB::table('types_paniers')->insert(array_merge([
        'structure_id' => $structure->id,
        'nom' => 'Panier simple',
        'prix_cible' => '13.80',
        'created_at' => now(),
        'updated_at' => now(),
    ], $valeurs));
}

describe('types de paniers (EF-A-02)', function () {
    it('crée un type de panier dans le Jardin courant', function () {
        $this->courante->definir($this->a->id);

        $type = TypePanier::create([
            'nom' => 'Panier simple',
            'prix_cible' => '13.80',
        ]);

        expect($type->structure_id)->toBe($this->a->id)
            ->and($type->prix_cible)->toBe('13.80');
    });

    it('refuse en base un prix cible nul', function () {
        expect(fn () => insererTypePanierBrut($this->a, ['prix_cible' => '0']))
            ->toThrow(QueryException::class, 'violates check constraint');
    });

    it('refuse en base deux types de même nom dans un Jardin', function () {
        insererTypePanierBrut($this->a);

        expect(fn () => insererTypePanierBrut($this->a))
            ->toThrow(QueryException::class, 'violates unique constraint');
    });

    it('accepte le même nom de type dans deux Jardins', function () {
        insererTypePanierBrut($this->a);
        insererTypePanierBrut($this->b);

        expect(DB::table('types_paniers')->count())->toBe(2);
    });
});

describe('isolation des types de paniers', function () {
    beforeEach(function () {
        $this->typeB = $this->courante->sansFiltre(fn () => TypePanier::factory()->create([
            'structure_id' => $this->b->id,
            'nom' => 'Panier familial',
        ]));
    });

    it('ne renvoie que les types du Jardin courant', function () {
        $this->courante->definir($this->a->id);
        TypePanier::create(['nom' => 'Panier simple', 'prix_cible' => '13.80']);

        expect(TypePanier::pluck('nom')->all())->toBe(['Panier simple']);
    });

    it("ne trouve pas un type d'un autre Jardin par son identifiant", function () {
        $this->courante->definir($this->a->id);

        expect(TypePanier::find($this->typeB->id))->toBeNull();
    });

    it('refuse de créer un type dans un autre Jardin', function () {
        $this->courante->definir($this->a->id);

        expect(fn () => TypePanier::create([
            'structure_id' => $this->b->id,
            'nom' => 'Intrus',
            'prix_cible' => '10.00',
        ]))->toThrow(StructureNonAutoriseeException::class);
    });
});
