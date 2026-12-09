<?php

namespace Tests\Support;

use App\Enums\Grandeur;
use App\Enums\TypeAlerte;
use App\Models\Alerte;
use App\Models\Boitier;
use App\Models\Mesure;
use App\Models\Serre;
use App\Models\Structure;
use App\Support\StructureCourante;
use Illuminate\Support\Str;

/**
 * Données du module C pour les tests de l'API, créées hors requête HTTP
 * (donc sans filtre, avec la structure explicite).
 */
final class DonneesSerres
{
    public static function serre(Structure $structure, ?string $nom = null): Serre
    {
        $attributs = ['structure_id' => $structure->id] + ($nom === null ? [] : ['nom' => $nom]);

        return app(StructureCourante::class)->sansFiltre(fn () => Serre::factory()->create($attributs));
    }

    /**
     * @return array{0: Boitier, 1: string} Le boîtier et son jeton en clair.
     */
    public static function boitier(Serre $serre, string $nom): array
    {
        return app(StructureCourante::class)->sansFiltre(fn () => Boitier::creerPour($serre, $nom));
    }

    /**
     * @param  array<string, mixed>  $valeurs
     */
    public static function mesure(Boitier $boitier, string $mesureLe, array $valeurs = ['temperature' => 20.0]): Mesure
    {
        return app(StructureCourante::class)->sansFiltre(function () use ($boitier, $mesureLe, $valeurs): Mesure {
            $mesure = new Mesure(['uuid' => (string) Str::uuid(), 'mesure_le' => $mesureLe] + $valeurs);
            $mesure->structure_id = $boitier->structure_id;
            $mesure->serre_id = $boitier->serre_id;
            $mesure->boitier_id = $boitier->id;
            $mesure->save();

            return $mesure;
        });
    }

    /** Alerte de seuil sur une grandeur ; fermée si $finLe est donnée. */
    public static function alerteSeuil(Serre $serre, Grandeur $grandeur, string $debutLe, ?string $finLe = null): Alerte
    {
        return app(StructureCourante::class)->sansFiltre(function () use ($serre, $grandeur, $debutLe, $finLe): Alerte {
            $alerte = new Alerte;
            $alerte->forceFill([
                'structure_id' => $serre->structure_id,
                'serre_id' => $serre->id,
                'type' => TypeAlerte::Seuil,
                'grandeur' => $grandeur,
                'valeur' => 42.0,
                'message' => "{$grandeur->libelle()} hors seuil",
                'debut_le' => $debutLe,
                'fin_le' => $finLe,
            ])->save();

            return $alerte;
        });
    }

    /** Alerte « capteur muet » d'un boîtier. */
    public static function alerteCapteurMuet(Boitier $boitier, string $debutLe): Alerte
    {
        return app(StructureCourante::class)->sansFiltre(function () use ($boitier, $debutLe): Alerte {
            $alerte = new Alerte;
            $alerte->forceFill([
                'structure_id' => $boitier->structure_id,
                'serre_id' => $boitier->serre_id,
                'boitier_id' => $boitier->id,
                'type' => TypeAlerte::CapteurMuet,
                'message' => "Le boîtier {$boitier->nom} ne répond plus",
                'debut_le' => $debutLe,
            ])->save();

            return $alerte;
        });
    }
}
