<?php

use App\Livewire\Paniers\ListePeriodes;
use App\Models\Structure;
use App\Support\StructureCourante;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesEtPermissionsSeeder::class);

    $this->a = app(StructureCourante::class)->sansFiltre(
        fn () => Structure::factory()->create(['nom_commercial' => 'Jardin A'])
    );

    agirDans($this->a, 'equipe');
});

/**
 * Soumet des dates en contournant l'interface (les champs recalculés par Livewire
 * ne sont jamais invalides côté client) : le composant est instancié à la main,
 * comme le serait une requête trafiquée.
 *
 * @param  array<string, string>  $valeurs
 * @return array<string, array<int, string>>
 */
function creerPeriodeDirecte(array $valeurs): array
{
    $composant = new ListePeriodes;
    $composant->type = $valeurs['type'];
    $composant->debut = $valeurs['debut'];
    $composant->fin = $valeurs['fin'];

    try {
        $composant->creer();
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

describe('calcul automatique des dates', function () {
    it('cale une semaine sur le lundi et le dimanche de la date saisie', function () {
        $composant = Livewire::test(ListePeriodes::class)
            ->set('type', 'semaine')
            ->set('debut', '2026-12-02'); // mercredi

        expect($composant->instance()->debut)->toBe('2026-11-30') // lundi
            ->and($composant->instance()->fin)->toBe('2026-12-06'); // dimanche
    });

    it('cale un mois sur le premier et le dernier jour du mois de la date saisie', function () {
        $composant = Livewire::test(ListePeriodes::class)
            ->set('debut', '2026-12-15')
            ->set('type', 'mois');

        expect($composant->instance()->debut)->toBe('2026-12-01')
            ->and($composant->instance()->fin)->toBe('2026-12-31');
    });

    it('recalcule les dates quand on change le type', function () {
        $composant = Livewire::test(ListePeriodes::class)
            ->set('type', 'semaine')
            ->set('debut', '2026-12-02')
            ->set('type', 'mois');

        expect($composant->instance()->debut)->toBe('2026-11-01')
            ->and($composant->instance()->fin)->toBe('2026-11-30');
    });
});

describe('validation des dates selon le type', function () {
    it('refuse une semaine qui ne commence pas un lundi', function () {
        $erreurs = creerPeriodeDirecte([
            'type' => 'semaine',
            'debut' => '2026-12-01', // mardi
            'fin' => '2026-12-06',
        ]);

        expect($erreurs)->toHaveKey('debut')
            ->and($erreurs['debut'])->toContain('Pour une période hebdomadaire, la date de début doit être un lundi.')
            ->and(DB::table('periodes')->count())->toBe(0);
    });

    it('refuse une semaine dont la fin n\'est pas le dimanche de la semaine', function () {
        $erreurs = creerPeriodeDirecte([
            'type' => 'semaine',
            'debut' => '2026-11-30', // lundi
            'fin' => '2026-12-04', // vendredi
        ]);

        expect($erreurs)->toHaveKey('fin')
            ->and($erreurs['fin'])->toContain('Pour une période hebdomadaire, la date de fin doit être le dimanche de la semaine du début.')
            ->and(DB::table('periodes')->count())->toBe(0);
    });

    it('refuse un mois qui ne commence pas le 1er du mois', function () {
        $erreurs = creerPeriodeDirecte([
            'type' => 'mois',
            'debut' => '2026-12-05',
            'fin' => '2026-12-31',
        ]);

        expect($erreurs)->toHaveKey('debut')
            ->and($erreurs['debut'])->toContain('Pour une période mensuelle, la date de début doit être le premier jour du mois.')
            ->and(DB::table('periodes')->count())->toBe(0);
    });

    it('refuse un mois qui ne se termine pas le dernier jour du mois', function () {
        $erreurs = creerPeriodeDirecte([
            'type' => 'mois',
            'debut' => '2026-12-01',
            'fin' => '2026-12-15',
        ]);

        expect($erreurs)->toHaveKey('fin')
            ->and($erreurs['fin'])->toContain('Pour une période mensuelle, la date de fin doit être le dernier jour du mois du début.')
            ->and(DB::table('periodes')->count())->toBe(0);
    });
});

describe('création de périodes valides', function () {
    it('crée une semaine entière du lundi au dimanche', function () {
        Livewire::test(ListePeriodes::class)
            ->set('type', 'semaine')
            ->set('debut', '2026-11-30') // lundi
            ->call('creer')
            ->assertHasNoErrors();

        $periode = DB::table('periodes')->sole();

        expect($periode->type)->toBe('semaine')
            ->and($periode->debut)->toBe('2026-11-30')
            ->and($periode->fin)->toBe('2026-12-06');
    });

    it('crée un mois entier', function () {
        Livewire::test(ListePeriodes::class)
            ->set('debut', '2026-12-15') // recalé sur le mois entier
            ->call('creer')
            ->assertHasNoErrors();

        $periode = DB::table('periodes')->sole();

        expect($periode->type)->toBe('mois')
            ->and($periode->debut)->toBe('2026-12-01')
            ->and($periode->fin)->toBe('2026-12-31');
    });
});
