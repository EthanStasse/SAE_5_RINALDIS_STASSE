<?php

use App\Exceptions\CompositionValideeException;
use App\Livewire\Paniers\PagePeriode;
use App\Models\Composition;
use App\Models\Legume;
use App\Models\LigneComposition;
use App\Models\Periode;
use App\Models\Structure;
use App\Models\TypePanier;
use App\Paniers\ValiderComposition;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    [$this->a, $this->b] = app(StructureCourante::class)
        ->sansFiltre(fn () => [
            Structure::factory()->create(['nom_commercial' => 'Jardin A']),
            Structure::factory()->create(['nom_commercial' => 'Jardin B']),
        ]);

    [$this->periodeA, $this->periodeB] = app(StructureCourante::class)
        ->sansFiltre(fn () => [
            Periode::factory()->create([
                'structure_id' => $this->a->id,
                'debut' => '2026-11-01',
                'fin' => '2026-11-30',
                'tolerance_pourcent' => '10.00',
            ]),
            Periode::factory()->create([
                'structure_id' => $this->b->id,
                'debut' => '2026-12-01',
                'fin' => '2026-12-31',
                'tolerance_pourcent' => '10.00',
            ]),
        ]);
});

/**
 * @param  array<string, mixed>  $valeurs
 */
function insererCompositionBrute(Structure $structure, Periode $periode, array $valeurs = []): void
{
    DB::table('compositions')->insert(array_merge([
        'structure_id' => $structure->id,
        'periode_id' => $periode->id,
        'tolerance_pourcent' => '10.00',
        'valide_le' => null,
        'valide_par' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ], $valeurs));
}

describe('validation des compositions (EF-A-13, US-A3)', function () {
    it('valide une composition avec sa date et son auteur', function () {
        $periode = jeuEssaiUsA1($this->a);
        agirDans($this->a, 'equipe');
        $equipe = auth()->user();

        $composition = app(ValiderComposition::class)->valider($periode, $equipe);

        expect($composition->valide_le)->not->toBeNull()
            ->and($composition->valide_par)->toBe($equipe->id)
            ->and($composition->tolerance_pourcent)->toBe('10.00')
            ->and($composition->lignes()->count())->toBeGreaterThan(0);
    });

    it('refuse la modification et la suppression d’une composition validée', function () {
        $periode = jeuEssaiUsA1($this->a);
        agirDans($this->a, 'equipe');
        $composition = app(ValiderComposition::class)->valider($periode, auth()->user());

        expect(fn () => $composition->update(['tolerance_pourcent' => '20.00']))
            ->toThrow(CompositionValideeException::class)
            ->and(fn () => $composition->delete())
            ->toThrow(CompositionValideeException::class);
    });

    it('refuse de modifier, ajouter ou supprimer une ligne validée', function () {
        $periode = jeuEssaiUsA1($this->a);
        agirDans($this->a, 'equipe');
        $composition = app(ValiderComposition::class)->valider($periode, auth()->user());
        $ligne = $composition->lignes()->firstOrFail();

        expect(fn () => $ligne->update(['quantite' => '99.000']))
            ->toThrow(CompositionValideeException::class)
            ->and(fn () => $ligne->delete())
            ->toThrow(CompositionValideeException::class);

        $legume = Legume::firstOrFail();
        $type = TypePanier::firstOrFail();

        expect(fn () => LigneComposition::create([
            'composition_id' => $composition->id,
            'type_panier_id' => $type->id,
            'legume_id' => $legume->id,
            'quantite' => '1.000',
            'nombre_paniers' => 1,
            'prix_cible' => '10.00',
            'prix_unitaire' => '1.00',
        ]))->toThrow(CompositionValideeException::class);
    });

    it('recalcule la validation et n’enregistre jamais un résultat falsifié transmis par l’écran', function () {
        $periode = jeuEssaiUsA1($this->a);
        agirDans($this->a, 'equipe');

        Livewire::test(PagePeriode::class, ['periodeId' => $periode->id])
            ->set('resultat', [
                'reussi' => true,
                'types' => [[
                    'nom' => 'Résultat falsifié',
                    'valeur' => '999,99 €',
                    'prixCible' => '10,00 €',
                    'ecart' => '+989,99 €',
                    'legumes' => [],
                ]],
                'reste' => [],
                'valeurReste' => '0,00 €',
            ])
            ->call('valider')
            ->assertSet('confirmation', 'La composition a été validée.');

        $composition = Composition::where('periode_id', $periode->id)->whereNotNull('valide_le')->firstOrFail();

        expect($composition->lignes()->where('type_panier_id', TypePanier::where('nom', 'Panier simple')->firstOrFail()->id)->exists())->toBeTrue()
            ->and($composition->lignes()->count())->toBeGreaterThan(0)
            ->and($composition->lignes()->where('prix_cible', '999.99')->exists())->toBeFalse();
    });

    it('autorise plusieurs brouillons mais une seule composition validée par période', function () {
        insererCompositionBrute($this->a, $this->periodeA);
        insererCompositionBrute($this->a, $this->periodeA);

        expect(DB::table('compositions')->where('periode_id', $this->periodeA->id)->count())->toBe(2);

        $draftId = DB::table('compositions')
            ->where('periode_id', $this->periodeA->id)
            ->value('id');
        DB::table('compositions')->where('id', $draftId)->update([
            'valide_le' => now(),
            'valide_par' => compteDans($this->a, 'equipe')->id,
        ]);

        expect(fn () => insererCompositionBrute($this->a, $this->periodeA, [
            'valide_le' => now(),
            'valide_par' => compteDans($this->a, 'equipe')->id,
        ]))->toThrow(QueryException::class);
    });

    it('refuse en base une ligne reliant une composition du Jardin A à un légume du Jardin B', function () {
        app(StructureCourante::class)->definir($this->a->id);
        $legumeB = app(StructureCourante::class)->sansFiltre(fn () => Legume::factory()->create([
            'structure_id' => $this->b->id,
        ]));
        $typeA = app(StructureCourante::class)->sansFiltre(fn () => TypePanier::factory()->create([
            'structure_id' => $this->a->id,
        ]));
        $composition = app(StructureCourante::class)->sansFiltre(fn () => Composition::create([
            'structure_id' => $this->a->id,
            'periode_id' => $this->periodeA->id,
            'tolerance_pourcent' => '10.00',
        ]));

        expect(fn () => DB::table('lignes_composition')->insert([
            'structure_id' => $this->a->id,
            'composition_id' => $composition->id,
            'type_panier_id' => $typeA->id,
            'legume_id' => $legumeB->id,
            'quantite' => '1.000',
            'nombre_paniers' => 1,
            'prix_cible' => '10.00',
            'prix_unitaire' => '1.80',
            'created_at' => now(),
            'updated_at' => now(),
        ]))->toThrow(QueryException::class);
    });

    it('isole les compositions en lecture', function () {
        app(StructureCourante::class)->sansFiltre(fn () => Composition::create([
            'structure_id' => $this->b->id,
            'periode_id' => $this->periodeB->id,
            'tolerance_pourcent' => '10.00',
        ]));

        app(StructureCourante::class)->definir($this->a->id);

        expect(Composition::count())->toBe(0);
    });

    it('geole les données après validation et refuse le calcul direct à l’insertion', function () {
        $periode = jeuEssaiUsA1($this->a);
        agirDans($this->a, 'equipe');
        app(ValiderComposition::class)->valider($periode, auth()->user());

        Livewire::test(PagePeriode::class, ['periodeId' => $periode->id])
            ->assertDontSee('Enregistrer le stock et les besoins')
            ->assertDontSee('Calculer')
            ->assertDontSee('Valider')
            ->assertSee('Composition validée');

        agirDans($this->a, 'insertion');

        Livewire::test(PagePeriode::class, ['periodeId' => $periode->id])
            ->call('valider')
            ->assertForbidden();
    });

    it('affiche l’historique au courant du Jardin mais pas celui d’un autre Jardin', function () {
        $periodeA = jeuEssaiUsA1($this->a);
        agirDans($this->a, 'equipe');
        app(ValiderComposition::class)->valider($periodeA, auth()->user());

        app(StructureCourante::class)->sansFiltre(fn () => Composition::create([
            'structure_id' => $this->b->id,
            'periode_id' => $this->periodeB->id,
            'tolerance_pourcent' => '10.00',
            'valide_le' => now(),
            'valide_par' => compteDans($this->b, 'equipe')->id,
        ]));

        $this->actingAs(compteDans($this->a, 'equipe'))
            ->get('/paniers/historique')
            ->assertOk()
            ->assertSee('Historique des compositions')
            ->assertDontSee('Jardin B');
    });
});
