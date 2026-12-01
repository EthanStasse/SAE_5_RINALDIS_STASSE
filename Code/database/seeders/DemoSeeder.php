<?php

namespace Database\Seeders;

use App\Models\BesoinPanier;
use App\Models\Legume;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\Serre;
use App\Models\Structure;
use App\Models\TypePanier;
use App\Models\User;
use App\Support\StructureCourante;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Données de démonstration : 2 Jardins, des comptes par rôle, quelques serres.
 * Mot de passe de tous les comptes : "password" (développement local uniquement).
 * Idempotent : peut être relancé.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        app(StructureCourante::class)->sansFiltre(function (): void {
            $thaon = Structure::firstOrCreate(
                ['nom_commercial' => 'Jardins de Cocagne de Thaon-les-Vosges'],
                ['email' => 'contact@thaon.cocagne.test', 'assujettie_tva' => false],
            );
            $graine = Structure::firstOrCreate(
                ['nom_commercial' => 'Graine de Cocagne'],
                ['email' => 'contact@graine.cocagne.test', 'assujettie_tva' => false],
            );

            $this->compte('admin.thaon@cocagne.test', 'Admin Thaon', $thaon, 'admin-structure');
            $this->compte('equipe.thaon@cocagne.test', 'Équipe Thaon', $thaon, 'equipe');
            $this->compte('insertion.thaon@cocagne.test', 'Salarié Thaon', $thaon, 'insertion');
            $this->compte('adherent.thaon@cocagne.test', 'Adhérent Thaon', $thaon, 'adherent');
            $this->compte('admin.graine@cocagne.test', 'Admin Graine', $graine, 'admin-structure');
            $this->compte('equipe.graine@cocagne.test', 'Équipe Graine', $graine, 'equipe');

            // Un compte présent dans les deux Jardins (CDC §11 : un compte, plusieurs rôles).
            $this->compte('double@cocagne.test', 'Compte double', $thaon, 'equipe');
            $this->compte('double@cocagne.test', 'Compte double', $graine, 'benevole');

            Serre::firstOrCreate(['structure_id' => $thaon->id, 'nom' => 'Serre nord'], ['emplacement' => 'Parcelle 1']);
            Serre::firstOrCreate(['structure_id' => $thaon->id, 'nom' => 'Serre sud'], ['emplacement' => 'Parcelle 2']);
            Serre::firstOrCreate(['structure_id' => $graine->id, 'nom' => 'Tunnel 1'], ['emplacement' => 'Entrée']);

            $this->paniersThaon($thaon);
        });

        setPermissionsTeamId(null);
    }

    private function paniersThaon(Structure $thaon): void
    {
        $periode = Periode::firstOrCreate(
            ['structure_id' => $thaon->id, 'type' => 'mois', 'debut' => '2026-12-01'],
            ['fin' => '2026-12-31', 'tolerance_pourcent' => '10.00'],
        );

        foreach ([
            ['Carottes', '1.80', 120],
            ['Pommes de terre', '1.50', 150],
            ['Courges', '2.20', 80],
            ['Poireaux', '3.00', 60],
        ] as [$nom, $prix, $stock]) {
            $legume = Legume::firstOrCreate(
                ['structure_id' => $thaon->id, 'nom' => $nom],
                ['unite' => 'kg', 'prix_unitaire' => $prix, 'pas' => '0.100'],
            );

            LigneStock::firstOrCreate(
                ['structure_id' => $thaon->id, 'periode_id' => $periode->id, 'legume_id' => $legume->id],
                ['quantite' => $stock],
            );
        }

        foreach ([
            ['Panier simple', '13.80', 25],
            ['Panier familial', '23.70', 15],
        ] as [$nom, $prix, $nombre]) {
            $type = TypePanier::firstOrCreate(
                ['structure_id' => $thaon->id, 'nom' => $nom],
                ['prix_cible' => $prix],
            );

            BesoinPanier::firstOrCreate(
                ['structure_id' => $thaon->id, 'periode_id' => $periode->id, 'type_panier_id' => $type->id],
                ['nombre_paniers' => $nombre],
            );
        }
    }

    private function compte(string $email, string $nom, Structure $structure, string $role): void
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $nom, 'password' => Hash::make('password')],
        );

        setPermissionsTeamId($structure->id);
        $user->unsetRelation('roles');

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }
    }
}
