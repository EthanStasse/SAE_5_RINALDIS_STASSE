<?php

use App\Models\Structure;
use App\Support\StructureCourante;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);
});

describe('jeu d’essai des paniers (US-A1)', function () {
    it('charge 797,00 € de stock pour le Jardin de Thaon', function () {
        $this->seed(DemoSeeder::class);
        $thaon = Structure::where('nom_commercial', 'like', '%Thaon%')->firstOrFail();
        app(StructureCourante::class)->definir($thaon->id);

        $total = DB::table('lignes_stock')
            ->join('legumes', 'legumes.id', '=', 'lignes_stock.legume_id')
            ->where('lignes_stock.structure_id', $thaon->id)
            ->selectRaw('ROUND(SUM(lignes_stock.quantite * legumes.prix_unitaire), 2) as total')
            ->value('total');

        expect($total)->toBe('797.00');
    });

    it('charge 700,50 € de besoins pour le Jardin de Thaon', function () {
        $this->seed(DemoSeeder::class);
        $thaon = Structure::where('nom_commercial', 'like', '%Thaon%')->firstOrFail();
        app(StructureCourante::class)->definir($thaon->id);

        $total = DB::table('besoins_paniers')
            ->join('types_paniers', 'types_paniers.id', '=', 'besoins_paniers.type_panier_id')
            ->where('besoins_paniers.structure_id', $thaon->id)
            ->selectRaw('ROUND(SUM(besoins_paniers.nombre_paniers * types_paniers.prix_cible), 2) as total')
            ->value('total');

        expect($total)->toBe('700.50');
    });

    it('ne crée pas de doublons quand le seeder est exécuté deux fois', function () {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $thaon = Structure::where('nom_commercial', 'like', '%Thaon%')->firstOrFail();

        expect(DB::table('legumes')->where('structure_id', $thaon->id)->count())->toBe(4)
            ->and(DB::table('types_paniers')->where('structure_id', $thaon->id)->count())->toBe(2)
            ->and(DB::table('periodes')->where('structure_id', $thaon->id)->count())->toBe(1)
            ->and(DB::table('lignes_stock')->where('structure_id', $thaon->id)->count())->toBe(4)
            ->and(DB::table('besoins_paniers')->where('structure_id', $thaon->id)->count())->toBe(2);
    });
});
