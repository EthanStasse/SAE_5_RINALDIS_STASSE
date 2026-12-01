<?php

use App\Models\BesoinPanier;
use App\Models\Legume;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\Structure;
use App\Models\TypePanier;
use App\Models\User;
use App\Support\StructureCourante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
 * Aides partagées par les tests. Les rôles doivent avoir été créés
 * (RolesEtPermissionsSeeder) avant de les appeler.
 */

/** Crée un compte ayant ce rôle dans ce Jardin. */
/**
 * Crée un compte ayant ce rôle dans ce Jardin.
 * EF-D-08 : comme dans la réalité, un administrateur a sa double authentification
 * activée ; passer $doubleAuthentification = false pour tester le cas contraire.
 */
function compteDans(Structure $structure, string $role, bool $doubleAuthentification = true): User
{
    $fabrique = User::factory();

    if ($doubleAuthentification && in_array($role, ['admin-reseau', 'admin-structure'], true)) {
        $fabrique = $fabrique->avecDoubleAuthentification();
    }

    $user = $fabrique->create();
    setPermissionsTeamId($structure->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

/**
 * Pour les tests Livewire, qui ne passent pas par les middlewares HTTP :
 * on se connecte et on fixe le Jardin courant à la main.
 */
function agirDans(Structure $structure, string $role): User
{
    $user = compteDans($structure, $role);
    test()->actingAs($user);
    app(StructureCourante::class)->definir($structure->id);
    setPermissionsTeamId($structure->id);

    return $user;
}

/** Crée les données de l'exemple US-A1 pour les tests. */
function jeuEssaiUsA1(Structure $structure): Periode
{
    $courante = app(StructureCourante::class);
    $precedente = $courante->id();
    $courante->definir($structure->id);

    try {
        $periode = Periode::factory()->create([
            'structure_id' => $structure->id,
            'type' => 'mois',
            'debut' => '2026-12-01',
            'fin' => '2026-12-31',
            'tolerance_pourcent' => '10.00',
        ]);

        foreach ([
            ['Carottes', '1.80', 120],
            ['Pommes de terre', '1.50', 150],
            ['Courges', '2.20', 80],
            ['Poireaux', '3.00', 60],
        ] as [$nom, $prix, $stock]) {
            $legume = Legume::factory()->create([
                'structure_id' => $structure->id,
                'nom' => $nom,
                'unite' => 'kg',
                'prix_unitaire' => $prix,
                'pas' => '0.100',
            ]);

            LigneStock::create([
                'structure_id' => $structure->id,
                'periode_id' => $periode->id,
                'legume_id' => $legume->id,
                'quantite' => $stock,
            ]);
        }

        foreach ([
            ['Panier simple', '13.80', 25],
            ['Panier familial', '23.70', 15],
        ] as [$nom, $prix, $nombre]) {
            $type = TypePanier::factory()->create([
                'structure_id' => $structure->id,
                'nom' => $nom,
                'prix_cible' => $prix,
            ]);

            BesoinPanier::create([
                'structure_id' => $structure->id,
                'periode_id' => $periode->id,
                'type_panier_id' => $type->id,
                'nombre_paniers' => $nombre,
            ]);
        }

        return $periode;
    } finally {
        if ($precedente === null) {
            $courante->oublier();
        } else {
            $courante->definir($precedente);
        }
    }
}
