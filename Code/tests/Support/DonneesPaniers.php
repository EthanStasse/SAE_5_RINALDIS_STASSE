<?php

namespace Tests\Support;

use App\Models\BesoinPanier;
use App\Models\Composition;
use App\Models\Legume;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\Structure;
use App\Models\TypePanier;
use App\Models\User;
use App\Support\StructureCourante;

/**
 * Données du module A pour les tests de l'API, créées hors requête HTTP
 * (donc sans filtre, avec la structure explicite).
 */
final class DonneesPaniers
{
    public static function legume(Structure $structure, string $nom, string $prix = '1.80', string $pas = '0.100'): Legume
    {
        return self::sansFiltre(fn () => Legume::factory()->create([
            'structure_id' => $structure->id,
            'nom' => $nom,
            'unite' => 'kg',
            'prix_unitaire' => $prix,
            'pas' => $pas,
        ]));
    }

    public static function type(Structure $structure, string $nom, string $prix = '13.80'): TypePanier
    {
        return self::sansFiltre(fn () => TypePanier::factory()->create([
            'structure_id' => $structure->id,
            'nom' => $nom,
            'prix_cible' => $prix,
        ]));
    }

    public static function periode(Structure $structure, string $debut = '2026-12-01', string $fin = '2026-12-31', string $type = 'mois'): Periode
    {
        return self::sansFiltre(fn () => Periode::factory()->create([
            'structure_id' => $structure->id,
            'type' => $type,
            'debut' => $debut,
            'fin' => $fin,
        ]));
    }

    public static function stock(Periode $periode, Legume $legume, string $quantite): LigneStock
    {
        return self::sansFiltre(fn () => LigneStock::create([
            'structure_id' => $periode->structure_id,
            'periode_id' => $periode->id,
            'legume_id' => $legume->id,
            'quantite' => $quantite,
        ]));
    }

    public static function besoin(Periode $periode, TypePanier $type, int $nombre): BesoinPanier
    {
        return self::sansFiltre(fn () => BesoinPanier::create([
            'structure_id' => $periode->structure_id,
            'periode_id' => $periode->id,
            'type_panier_id' => $type->id,
            'nombre_paniers' => $nombre,
        ]));
    }

    /** Composition sans ligne, validée par $auteur si donné, sinon brouillon. */
    public static function composition(Periode $periode, ?User $auteur = null): Composition
    {
        return self::sansFiltre(function () use ($periode, $auteur): Composition {
            $composition = new Composition;
            $composition->forceFill([
                'structure_id' => $periode->structure_id,
                'periode_id' => $periode->id,
                'tolerance_pourcent' => '10.00',
                'valide_le' => $auteur === null ? null : now(),
                'valide_par' => $auteur?->id,
            ])->save();

            return $composition;
        });
    }

    /**
     * @template T
     *
     * @param  callable(): T  $creation
     * @return T
     */
    private static function sansFiltre(callable $creation): mixed
    {
        return app(StructureCourante::class)->sansFiltre($creation);
    }
}
