<?php

/*
 * API utilisateurs : calcul (ComposeurPaniers), validation (ValiderComposition)
 * et historique des compositions (EF-A-13, US-A3).
 */

use App\Livewire\Paniers\PagePeriode;
use App\Models\Composition;
use App\Models\LigneComposition;
use App\Models\Structure;
use App\Paniers\ValiderComposition;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Livewire\Livewire;
use Tests\Support\AppelsApi;
use Tests\Support\DonneesPaniers;

uses(AppelsApi::class);

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = Structure::factory()->create();
    $this->b = Structure::factory()->create();

    // Jeu d'essai US-A1 : 4 légumes, 2 types de paniers, calcul réussi.
    $this->periode = jeuEssaiUsA1($this->a);
    $this->periodeB = jeuEssaiUsA1($this->b);

    $this->equipeUser = compteDans($this->a, 'equipe');
    $this->equipe = $this->jetonPour($this->equipeUser);
    $this->insertion = $this->jetonPour(compteDans($this->a, 'insertion'));
    $this->benevole = $this->jetonPour(compteDans($this->a, 'benevole'));

    $this->sansFiltre = fn (callable $f) => app(StructureCourante::class)->sansFiltre($f);
});

describe('calcul', function () {
    it('propose une composition sans rien enregistrer', function () {
        $reponse = $this->appelApi('POST', "/periodes/{$this->periode->id}/calculer", $this->equipe)
            ->assertOk()
            ->assertJsonPath('periode_id', $this->periode->id)
            ->assertJsonPath('reussi', true)
            ->assertJsonPath('message', null)
            ->assertJsonCount(2, 'paniers')
            ->assertJsonCount(4, 'reste');

        foreach ($reponse->json('paniers') as $panier) {
            expect($panier['valeur'])->toMatch('/^\d+\.\d{2}$/')
                ->and((float) $panier['valeur'])->toBeGreaterThanOrEqual((float) $panier['prix_cible'])
                ->and($panier['legumes'])->not->toBeEmpty();
        }

        expect(($this->sansFiltre)(fn () => Composition::count()))->toBe(0);
    });

    it("donne le même résultat que l'écran du site (recopie de PagePeriode::calculer)", function () {
        agirDans($this->a, 'equipe');
        $site = Livewire::test(PagePeriode::class, ['periodeId' => $this->periode->id])
            ->call('calculer')
            ->get('resultat');

        $api = $this->appelApi('POST', "/periodes/{$this->periode->id}/calculer", $this->equipe)->json();

        // Écran : « 13,90 € » et « 1,2 » ; API : « 13.90 » et « 1.200 ».
        $euros = fn (string $montant): string => str_replace('.', ',', $montant).' €';
        $quantite = fn (string $q): string => str_replace('.', ',', rtrim(rtrim($q, '0'), '.'));

        expect($site['reussi'])->toBeTrue()
            ->and(array_column($api['paniers'], 'nom'))->toBe(array_column($site['types'], 'nom'))
            ->and(array_map($euros, array_column($api['paniers'], 'valeur')))->toBe(array_column($site['types'], 'valeur'))
            ->and(array_map($euros, array_column($api['paniers'], 'prix_cible')))->toBe(array_column($site['types'], 'prixCible'))
            ->and($euros($api['valeur_reste']))->toBe($site['valeurReste'])
            ->and(array_map($quantite, array_column($api['reste'], 'quantite')))->toBe(array_column($site['reste'], 'quantite'));

        foreach ($api['paniers'] as $i => $panier) {
            expect(array_map($quantite, array_column($panier['legumes'], 'quantite')))
                ->toBe(array_column($site['types'][$i]['legumes'], 'quantite'));
        }
    });

    it('renvoie le message du site quand le stock ne suffit pas', function () {
        $vide = DonneesPaniers::periode($this->a, '2027-01-01', '2027-01-31');
        DonneesPaniers::besoin($vide, DonneesPaniers::type($this->a, 'Panier solo', '10.00'), 3);

        $this->appelApi('POST', "/periodes/{$vide->id}/calculer", $this->equipe)
            ->assertOk()
            ->assertJsonPath('reussi', false)
            ->assertJsonPath('raison_echec', 'stock_total_insuffisant')
            ->assertJsonPath('manque', '30.00')
            ->assertJsonPath('message', 'il manque au moins 30,00 € de légumes')
            ->assertJsonPath('paniers', []);
    });

    it('refuse le calcul sans gerer-paniers, comme le site', function () {
        $this->appelApi('POST', "/periodes/{$this->periode->id}/calculer", $this->insertion)->assertForbidden();
    });

    it("répond 404 pour une période d'un autre Jardin", function () {
        $this->appelApi('POST', "/periodes/{$this->periodeB->id}/calculer", $this->equipe)->assertNotFound();
    });

    it('refuse sans jeton', function () {
        $this->appelApi('POST', "/periodes/{$this->periode->id}/calculer")->assertUnauthorized();
    });
});

describe('validation', function () {
    it('valide avec ValiderComposition : date, auteur, lignes et prix figés', function () {
        $reponse = $this->appelApi('POST', "/periodes/{$this->periode->id}/valider", $this->equipe)
            ->assertCreated()
            ->assertJsonPath('data.validee', true)
            ->assertJsonPath('data.periode.id', $this->periode->id)
            ->assertJsonPath('data.valide_par.id', $this->equipeUser->id)
            ->assertJsonPath('data.tolerance_pourcent', '10.00');

        $lignes = $reponse->json('data.lignes');
        expect($lignes)->not->toBeEmpty()
            ->and($lignes[0])->toHaveKeys(['type_panier', 'legume', 'quantite', 'nombre_paniers', 'prix_cible', 'prix_unitaire']);

        ($this->sansFiltre)(function () use ($reponse) {
            $composition = Composition::findOrFail($reponse->json('data.id'));
            expect($composition->valide_le)->not->toBeNull()
                ->and($composition->structure_id)->toBe($this->a->id)
                ->and(LigneComposition::where('composition_id', $composition->id)->count())->toBe(count($reponse->json('data.lignes')));
        });

        // La période est maintenant figée.
        $this->appelApi('GET', "/periodes/{$this->periode->id}", $this->insertion)
            ->assertJsonPath('data.est_validee', true)
            ->assertJsonPath('data.composition_validee_id', $reponse->json('data.id'));
    });

    it('donne les mêmes lignes que la validation depuis le site', function () {
        $api = $this->appelApi('POST', "/periodes/{$this->periode->id}/valider", $this->equipe)->assertCreated();

        $periodeSite = jeuEssaiUsA1(Structure::factory()->create());
        $siteUser = compteDans(Structure::find($periodeSite->structure_id), 'equipe');
        $site = app(ValiderComposition::class);
        app(StructureCourante::class)->definir($periodeSite->structure_id);
        $composition = $site->valider($periodeSite, $siteUser)->load(['lignes.legume', 'lignes.typePanier']);
        app(StructureCourante::class)->oublier();

        $resume = fn (array $lignes) => collect($lignes)
            ->map(fn (array $l) => "{$l['type_panier']}|{$l['legume']}|{$l['quantite']}")
            ->sort()->values()->all();

        expect($resume($api->json('data.lignes')))->toBe($resume($composition->lignes->map(fn (LigneComposition $l) => [
            'type_panier' => $l->typePanier->nom,
            'legume' => $l->legume->nom,
            'quantite' => (string) $l->quantite,
        ])->all()));
    });

    it('refuse une seconde validation (409)', function () {
        $this->appelApi('POST', "/periodes/{$this->periode->id}/valider", $this->equipe)->assertCreated();

        $this->appelApi('POST', "/periodes/{$this->periode->id}/valider", $this->equipe)->assertConflict();
        $this->appelApi('POST', "/periodes/{$this->periode->id}/calculer", $this->equipe)->assertConflict();

        expect(($this->sansFiltre)(fn () => Composition::where('periode_id', $this->periode->id)->count()))->toBe(1);
    });

    it('refuse de valider un calcul impossible (422), sans rien enregistrer', function () {
        $vide = DonneesPaniers::periode($this->a, '2027-01-01', '2027-01-31');
        DonneesPaniers::besoin($vide, DonneesPaniers::type($this->a, 'Panier solo', '10.00'), 3);

        $this->appelApi('POST', "/periodes/{$vide->id}/valider", $this->equipe)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'La composition ne peut pas être validée : le stock ou les besoins ne permettent pas son calcul.');

        expect(($this->sansFiltre)(fn () => Composition::count()))->toBe(0);
    });

    it('refuse la validation sans gerer-paniers', function () {
        $this->appelApi('POST', "/periodes/{$this->periode->id}/valider", $this->insertion)->assertForbidden();
    });

    it("répond 404 pour une période d'un autre Jardin", function () {
        $this->appelApi('POST', "/periodes/{$this->periodeB->id}/valider", $this->equipe)->assertNotFound();

        expect(($this->sansFiltre)(fn () => Composition::count()))->toBe(0);
    });
});

describe('historique', function () {
    beforeEach(function () {
        $id = $this->appelApi('POST', "/periodes/{$this->periode->id}/valider", $this->equipe)->json('data.id');
        $this->validee = ($this->sansFiltre)(fn () => Composition::findOrFail($id));
        $this->compositionB = DonneesPaniers::composition($this->periodeB, compteDans($this->b, 'equipe'));
    });

    it('liste les compositions du Jardin, validées les plus récentes en premier', function () {
        $brouillon = DonneesPaniers::composition(DonneesPaniers::periode($this->a, '2027-02-01', '2027-02-28'));

        $this->appelApi('GET', '/compositions', $this->insertion)
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $this->validee->id)
            ->assertJsonPath('data.0.periode.debut', '2026-12-01')
            ->assertJsonPath('data.0.valide_par.id', $this->equipeUser->id)
            ->assertJsonMissingPath('data.0.lignes')
            ->assertJsonPath('data.1.id', $brouillon->id)
            ->assertJsonPath('data.1.validee', false);

        $this->appelApi('GET', "/compositions?periode_id={$this->periode->id}", $this->insertion)
            ->assertJsonPath('meta.total', 1);
    });

    it('montre une composition avec ses lignes', function () {
        $this->appelApi('GET', "/compositions/{$this->validee->id}", $this->insertion)
            ->assertOk()
            ->assertJsonPath('data.id', $this->validee->id)
            ->assertJsonPath('data.lignes.0.unite', 'kg');
    });

    it("répond 404 pour une composition d'un autre Jardin", function (string $methode) {
        $this->appelApi($methode, "/compositions/{$this->compositionB->id}", $this->equipe)->assertNotFound();
    })->with(['GET', 'PUT', 'DELETE']);

    it('refuse la lecture sans voir-paniers', function () {
        $this->appelApi('GET', '/compositions', $this->benevole)->assertForbidden();
        $this->appelApi('GET', "/compositions/{$this->validee->id}", $this->benevole)->assertForbidden();
    });

    it('refuse un filtre invalide', function () {
        $this->appelApi('GET', '/compositions?par_page=1000', $this->insertion)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('par_page');
    });

    it('refuse sans jeton', function () {
        $this->appelApi('GET', '/compositions')->assertUnauthorized();
    });

    it('ne modifie ni ne supprime une composition validée (409)', function (string $methode) {
        $this->appelApi($methode, "/compositions/{$this->validee->id}", $this->equipe, ['tolerance_pourcent' => 50])
            ->assertConflict();

        ($this->sansFiltre)(function () {
            $composition = Composition::find($this->validee->id);
            expect($composition)->not->toBeNull()
                ->and((string) $composition->tolerance_pourcent)->toBe('10.00')
                ->and(LigneComposition::where('composition_id', $composition->id)->count())->toBeGreaterThan(0);
        });
    })->with(['PUT', 'PATCH', 'DELETE']);

    it('vérifie la permission avant le blocage (403 et non 409)', function () {
        $this->appelApi('DELETE', "/compositions/{$this->validee->id}", $this->insertion)->assertForbidden();
    });

    it('supprime un brouillon de composition', function () {
        $brouillon = DonneesPaniers::composition(DonneesPaniers::periode($this->a, '2027-02-01', '2027-02-28'));

        $this->appelApi('DELETE', "/compositions/{$brouillon->id}", $this->equipe)->assertNoContent();

        expect(($this->sansFiltre)(fn () => Composition::find($brouillon->id)))->toBeNull();
    });

    it("n'a pas de route de création (405) : une composition naît de la validation", function () {
        $this->appelApi('POST', '/compositions', $this->equipe, ['periode_id' => $this->periode->id])
            ->assertMethodNotAllowed();
    });
});
