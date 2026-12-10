<?php

namespace App\Api\Paniers;

use App\Models\BesoinPanier;
use App\Models\LigneStock;
use App\Models\Periode;
use Illuminate\Support\Facades\DB;

/**
 * Enregistrement du stock et des besoins d'une période pour l'API.
 * Logique recopiée de PagePeriode::enregistrerDonnees() :
 * - stock : quantité vide = 0, la ligne est créée ou mise à jour ;
 * - besoins : 0 ou vide = besoin supprimé, sinon créé ou mis à jour.
 * Les légumes et types absents de la requête ne changent pas.
 *
 * Les identifiants ont déjà été vérifiés (même Jardin) par la validation.
 */
final class EnregistreurStockBesoins
{
    /**
     * @param  list<array{legume_id: int|string, quantite?: mixed}>  $lignes
     */
    public function enregistrerStock(Periode $periode, array $lignes): void
    {
        DB::transaction(function () use ($periode, $lignes): void {
            foreach ($lignes as $saisie) {
                $quantite = trim((string) ($saisie['quantite'] ?? ''));

                $ligne = LigneStock::firstOrNew([
                    'periode_id' => $periode->id,
                    'legume_id' => (int) $saisie['legume_id'],
                ]);
                $ligne->setAttribute('quantite', $quantite === '' ? '0' : str_replace(',', '.', $quantite));
                $ligne->save();
            }
        });
    }

    /**
     * @param  list<array{type_panier_id: int|string, nombre_paniers?: mixed}>  $besoins
     */
    public function enregistrerBesoins(Periode $periode, array $besoins): void
    {
        DB::transaction(function () use ($periode, $besoins): void {
            foreach ($besoins as $saisie) {
                $typeId = (int) $saisie['type_panier_id'];
                $nombre = trim((string) ($saisie['nombre_paniers'] ?? ''));

                $besoin = BesoinPanier::query()
                    ->where('periode_id', $periode->id)
                    ->where('type_panier_id', $typeId)
                    ->first();

                if ($nombre === '' || (int) $nombre === 0) {
                    $besoin?->delete();

                    continue;
                }

                $besoin ??= new BesoinPanier(['periode_id' => $periode->id, 'type_panier_id' => $typeId]);
                $besoin->nombre_paniers = (int) $nombre;
                $besoin->save();
            }
        });
    }
}
