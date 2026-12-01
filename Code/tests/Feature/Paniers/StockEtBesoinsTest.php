<?php

use App\Models\BesoinPanier;
use App\Models\Legume;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\Structure;
use App\Models\TypePanier;
use App\Support\StructureCourante;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->courante = app(StructureCourante::class);

    [
        $this->a,
        $this->b,
        $this->periodeA,
        $this->periodeB,
        $this->legumeA,
        $this->legumeB,
        $this->typeA,
        $this->typeB,
    ] = $this->courante->sansFiltre(function () {
        $a = Structure::factory()->create(['nom_commercial' => 'Jardin A']);
        $b = Structure::factory()->create(['nom_commercial' => 'Jardin B']);

        return [
            $a,
            $b,
            Periode::factory()->create(['structure_id' => $a->id]),
            Periode::factory()->create(['structure_id' => $b->id]),
            Legume::factory()->create(['structure_id' => $a->id, 'nom' => 'Carottes']),
            Legume::factory()->create(['structure_id' => $b->id, 'nom' => 'Poireaux']),
            TypePanier::factory()->create(['structure_id' => $a->id, 'nom' => 'Panier simple']),
            TypePanier::factory()->create(['structure_id' => $b->id, 'nom' => 'Panier familial']),
        ];
    });
});

/**
 * @param  array<string, mixed>  $valeurs
 */
function insererLigneStockBrute(Structure $structure, Periode $periode, Legume $legume, array $valeurs = []): void
{
    DB::table('lignes_stock')->insert(array_merge([
        'structure_id' => $structure->id,
        'periode_id' => $periode->id,
        'legume_id' => $legume->id,
        'quantite' => '10.000',
        'created_at' => now(),
        'updated_at' => now(),
    ], $valeurs));
}

/**
 * @param  array<string, mixed>  $valeurs
 */
function insererBesoinPanierBrut(Structure $structure, Periode $periode, TypePanier $typePanier, array $valeurs = []): void
{
    DB::table('besoins_paniers')->insert(array_merge([
        'structure_id' => $structure->id,
        'periode_id' => $periode->id,
        'type_panier_id' => $typePanier->id,
        'nombre_paniers' => 5,
        'created_at' => now(),
        'updated_at' => now(),
    ], $valeurs));
}

describe('stock d’une période (EF-A-04)', function () {
    it('crée une ligne de stock dans le Jardin courant', function () {
        $this->courante->definir($this->a->id);

        $ligne = LigneStock::create([
            'periode_id' => $this->periodeA->id,
            'legume_id' => $this->legumeA->id,
            'quantite' => '10.000',
        ]);

        expect($ligne->structure_id)->toBe($this->a->id)
            ->and($ligne->quantite)->toBe('10.000');
    });

    it('accepte en base une quantité nulle', function () {
        insererLigneStockBrute($this->a, $this->periodeA, $this->legumeA, ['quantite' => '0.000']);

        expect(DB::table('lignes_stock')->count())->toBe(1);
    });

    it('refuse en base une quantité négative', function () {
        expect(fn () => insererLigneStockBrute($this->a, $this->periodeA, $this->legumeA, ['quantite' => '-0.001']))
            ->toThrow(QueryException::class, 'violates check constraint');
    });

    it('refuse en base deux lignes pour le même légume et la même période', function () {
        insererLigneStockBrute($this->a, $this->periodeA, $this->legumeA);

        expect(fn () => insererLigneStockBrute($this->a, $this->periodeA, $this->legumeA))
            ->toThrow(QueryException::class, 'violates unique constraint');
    });

    it('refuse en base un stock qui relie une période du Jardin A à un légume du Jardin B', function () {
        expect(fn () => insererLigneStockBrute($this->a, $this->periodeA, $this->legumeB))
            ->toThrow(QueryException::class, 'violates foreign key constraint');
    });
});

describe('besoins de paniers d’une période (EF-A-05)', function () {
    it('crée un besoin dans le Jardin courant', function () {
        $this->courante->definir($this->a->id);

        $besoin = BesoinPanier::create([
            'periode_id' => $this->periodeA->id,
            'type_panier_id' => $this->typeA->id,
            'nombre_paniers' => 5,
        ]);

        expect($besoin->structure_id)->toBe($this->a->id)
            ->and($besoin->nombre_paniers)->toBe(5);
    });

    it('refuse en base zéro panier pour un besoin', function () {
        expect(fn () => insererBesoinPanierBrut($this->a, $this->periodeA, $this->typeA, ['nombre_paniers' => 0]))
            ->toThrow(QueryException::class, 'violates check constraint');
    });

    it('refuse en base un nombre négatif de paniers', function () {
        expect(fn () => insererBesoinPanierBrut($this->a, $this->periodeA, $this->typeA, ['nombre_paniers' => -1]))
            ->toThrow(QueryException::class);
    });

    it('refuse en base deux besoins pour le même type et la même période', function () {
        insererBesoinPanierBrut($this->a, $this->periodeA, $this->typeA);

        expect(fn () => insererBesoinPanierBrut($this->a, $this->periodeA, $this->typeA))
            ->toThrow(QueryException::class, 'violates unique constraint');
    });

    it('refuse en base un besoin qui relie une période du Jardin A à un type du Jardin B', function () {
        expect(fn () => insererBesoinPanierBrut($this->a, $this->periodeA, $this->typeB))
            ->toThrow(QueryException::class, 'violates foreign key constraint');
    });
});

describe('isolation du stock et des besoins entre Jardins', function () {
    it('ne renvoie que le stock et les besoins du Jardin courant', function () {
        insererLigneStockBrute($this->a, $this->periodeA, $this->legumeA);
        insererLigneStockBrute($this->b, $this->periodeB, $this->legumeB);
        insererBesoinPanierBrut($this->a, $this->periodeA, $this->typeA);
        insererBesoinPanierBrut($this->b, $this->periodeB, $this->typeB);
        $ligneBId = DB::table('lignes_stock')->where('structure_id', $this->b->id)->value('id');
        $besoinBId = DB::table('besoins_paniers')->where('structure_id', $this->b->id)->value('id');

        $this->courante->definir($this->a->id);

        expect(LigneStock::count())->toBe(1)
            ->and(BesoinPanier::count())->toBe(1)
            ->and(LigneStock::find($ligneBId))->toBeNull()
            ->and(BesoinPanier::find($besoinBId))->toBeNull();
    });
});
