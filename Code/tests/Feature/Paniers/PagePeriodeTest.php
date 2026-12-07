<?php

use App\Livewire\Paniers\ListePeriodes;
use App\Livewire\Paniers\PagePeriode;
use App\Models\BesoinPanier;
use App\Models\Legume;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\Structure;
use App\Models\TypePanier;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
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
            ]),
            Periode::factory()->create(['structure_id' => $this->b->id]),
        ]);
});

describe('liste des périodes (A6.3)', function () {
    it('envoie un visiteur vers la connexion', function () {
        $this->get('/paniers/periodes')->assertRedirect('/login');
    });

    it('affiche les périodes et le lien Panier à l’équipe', function () {
        $this->actingAs(compteDans($this->a, 'equipe'))
            ->get('/paniers/periodes')
            ->assertOk()
            ->assertSee('Périodes de paniers')
            ->assertSee('2026')
            ->assertSee('/paniers/periodes/'.$this->periodeA->id)
            ->assertSee('/paniers/legumes')
            ->assertSee('/paniers/types')
            ->assertDontSee('Jardin B');

        $this->get('/accueil')
            ->assertOk()
            ->assertSee('Panier')
            ->assertSee('/paniers/periodes')
            ->assertDontSee('/paniers/legumes')
            ->assertDontSee('/paniers/types');

        $this->actingAs(compteDans($this->a, 'benevole'))
            ->get('/accueil')
            ->assertOk()
            ->assertDontSee('/paniers/periodes')
            ->assertDontSee('/paniers/legumes')
            ->assertDontSee('/paniers/types');
    });

    it('permet à l’insertion de consulter les périodes sans les créer', function () {
        $this->actingAs(compteDans($this->a, 'insertion'))
            ->get('/paniers/periodes')
            ->assertOk()
            ->assertDontSee('Créer une période')
            ->assertDontSee('Gérer les légumes')
            ->assertDontSee('Gérer les types de paniers');

        agirDans($this->a, 'insertion');

        Livewire::test(ListePeriodes::class)
            ->call('creer')
            ->assertForbidden();
    });

    it('refuse la liste aux bénévoles et aux adhérents', function (string $role) {
        $this->actingAs(compteDans($this->a, $role))
            ->get('/paniers/periodes')
            ->assertForbidden();
    })->with([
        'bénévole' => 'benevole',
        'adhérent' => 'adherent',
    ]);

    it('crée une période avec son type, ses dates et sa tolérance dans le Jardin courant', function () {
        agirDans($this->a, 'equipe');

        Livewire::test(ListePeriodes::class)
            ->set('type', 'semaine')
            ->set('debut', '2027-01-04')
            ->set('fin', '2027-01-10')
            ->set('tolerancePourcent', '12')
            ->call('creer')
            ->assertHasNoErrors()
            ->assertSee('La période a été créée.');

        $periode = Periode::where('debut', '2027-01-04')->firstOrFail();

        expect($periode->structure_id)->toBe($this->a->id)
            ->and($periode->type)->toBe('semaine')
            ->and($periode->fin->toDateString())->toBe('2027-01-10')
            ->and($periode->tolerance_pourcent)->toBe('12.00');
    });

    it('refuse une fin antérieure au début et une tolérance hors limites', function (string $fin, string $tolerance) {
        agirDans($this->a, 'equipe');

        Livewire::test(ListePeriodes::class)
            ->set('type', 'mois')
            ->set('debut', '2027-01-10')
            ->set('fin', $fin)
            ->set('tolerancePourcent', $tolerance)
            ->call('creer')
            ->assertHasErrors();

        expect(DB::table('periodes')->where('structure_id', $this->a->id)->count())->toBe(1);
    })->with([
        'fin avant début' => ['2027-01-09', '10'],
        'tolérance négative' => ['2027-01-31', '-1'],
        'tolérance supérieure à 100' => ['2027-01-31', '100.01'],
        'tolérance décimale' => ['2027-01-31', '12.5'],
    ]);
});

describe('page d’une période (EF-A-03 à EF-A-06, EF-A-11, EF-A-12)', function () {
    it('envoie un visiteur vers la connexion', function () {
        $this->get('/paniers/periodes/'.$this->periodeA->id)->assertRedirect('/login');
    });

    it('affiche la saisie stock et besoins à l’équipe', function () {
        app(StructureCourante::class)->sansFiltre(function () {
            Legume::factory()->create([
                'structure_id' => $this->a->id,
                'nom' => 'Carottes',
            ]);
            TypePanier::factory()->create([
                'structure_id' => $this->a->id,
                'nom' => 'Panier simple',
            ]);
        });

        $this->actingAs(compteDans($this->a, 'equipe'))
            ->get('/paniers/periodes/'.$this->periodeA->id)
            ->assertOk()
            ->assertSee('Carottes')
            ->assertSee('Panier simple')
            ->assertSee('Calculer');
    });

    it('laisse l’insertion consulter la période sans afficher les commandes et refuse les appels directs', function () {
        app(StructureCourante::class)->sansFiltre(fn () => Legume::factory()->create([
            'structure_id' => $this->a->id,
            'nom' => 'Carottes',
        ]));

        $this->actingAs(compteDans($this->a, 'insertion'))
            ->get('/paniers/periodes/'.$this->periodeA->id)
            ->assertOk()
            ->assertSee('Carottes')
            ->assertDontSee('Calculer')
            ->assertDontSee('Enregistrer le stock et les besoins')
            ->assertDontSee('wire:model="quantitesStock', false)
            ->assertDontSee('wire:model="nombrePaniers', false);

        agirDans($this->a, 'insertion');

        Livewire::test(PagePeriode::class, ['periodeId' => $this->periodeA->id])
            ->call('calculer')
            ->assertForbidden();
    });

    it('refuse la page aux bénévoles et aux adhérents', function (string $role) {
        $this->actingAs(compteDans($this->a, $role))
            ->get('/paniers/periodes/'.$this->periodeA->id)
            ->assertForbidden();
    })->with([
        'bénévole' => 'benevole',
        'adhérent' => 'adherent',
    ]);

    it('renvoie 404 pour la période d’un autre Jardin, y compris dans une action Livewire', function () {
        $this->actingAs(compteDans($this->a, 'equipe'))
            ->get('/paniers/periodes/'.$this->periodeB->id)
            ->assertNotFound();

        agirDans($this->a, 'equipe');

        Livewire::test(PagePeriode::class, ['periodeId' => $this->periodeA->id])
            ->set('periodeId', $this->periodeB->id)
            ->assertNotFound();
    });

    it('refuse une action de stock avec un légume d’un autre Jardin', function () {
        $legumeB = app(StructureCourante::class)->sansFiltre(fn () => Legume::factory()->create([
            'structure_id' => $this->b->id,
        ]));

        agirDans($this->a, 'equipe');

        Livewire::test(PagePeriode::class, ['periodeId' => $this->periodeA->id])
            ->set('quantitesStock.'.$legumeB->id, '2.500')
            ->call('enregistrerDonnees')
            ->assertNotFound();

        expect(DB::table('lignes_stock')->where('legume_id', $legumeB->id)->exists())->toBeFalse();
    });

    it('enregistre les quantités de stock et le nombre de paniers pour la période', function () {
        agirDans($this->a, 'equipe');
        $legume = Legume::factory()->create(['structure_id' => $this->a->id, 'nom' => 'Carottes']);
        $type = TypePanier::factory()->create(['structure_id' => $this->a->id, 'nom' => 'Panier simple']);

        Livewire::test(PagePeriode::class, ['periodeId' => $this->periodeA->id])
            ->set('quantitesStock.'.$legume->id, '2,500')
            ->set('nombrePaniers.'.$type->id, '3')
            ->call('enregistrerDonnees')
            ->assertHasNoErrors()
            ->assertSee('Le stock et les besoins ont été enregistrés.');

        expect(LigneStock::where('periode_id', $this->periodeA->id)->firstOrFail()->quantite)->toBe('2.500')
            ->and(BesoinPanier::where('periode_id', $this->periodeA->id)->firstOrFail()->nombre_paniers)->toBe(3);
    });

    it('calcule les paniers à partir des données enregistrées sans les valider en base', function () {
        $periode = jeuEssaiUsA1($this->a);
        $stockAvant = DB::table('lignes_stock')->where('periode_id', $periode->id)->get()->toArray();
        $besoinsAvant = DB::table('besoins_paniers')->where('periode_id', $periode->id)->get()->toArray();

        agirDans($this->a, 'equipe');

        Livewire::test(PagePeriode::class, ['periodeId' => $periode->id])
            ->call('calculer')
            ->assertHasNoErrors()
            ->assertSee('Panier simple')
            ->assertSee('Panier familial')
            ->assertSee('Reste du stock');

        expect(DB::table('lignes_stock')->where('periode_id', $periode->id)->get()->toArray())->toEqual($stockAvant)
            ->and(DB::table('besoins_paniers')->where('periode_id', $periode->id)->get()->toArray())->toEqual($besoinsAvant);
    });

    it('affiche le manque quand la valeur totale du stock est insuffisante', function () {
        agirDans($this->a, 'equipe');
        $legume = Legume::factory()->create([
            'structure_id' => $this->a->id,
            'nom' => 'Carottes',
            'prix_unitaire' => '1.00',
            'pas' => '1.000',
        ]);
        $type = TypePanier::factory()->create([
            'structure_id' => $this->a->id,
            'prix_cible' => '700.50',
        ]);
        LigneStock::create([
            'periode_id' => $this->periodeA->id,
            'legume_id' => $legume->id,
            'quantite' => '600.000',
        ]);
        BesoinPanier::create([
            'periode_id' => $this->periodeA->id,
            'type_panier_id' => $type->id,
            'nombre_paniers' => 1,
        ]);

        Livewire::test(PagePeriode::class, ['periodeId' => $this->periodeA->id])
            ->call('calculer')
            ->assertHasNoErrors()
            ->assertSee('il manque au moins 100,50 € de légumes');
    });
});
