<?php

namespace App\Api\Paniers;

use App\Models\BesoinPanier;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Paniers\ComposeurPaniers;
use App\Paniers\FormateurMontant;
use App\Paniers\LegumeDisponible;
use App\Paniers\TypeDemande;
use LogicException;

/**
 * Calcul d'une composition pour l'API (POST /periodes/{periode}/calculer),
 * sans rien enregistrer. Logique recopiée de PagePeriode::calculer() : même
 * préparation des données pour ComposeurPaniers, mêmes messages d'échec.
 *
 * Différence avec l'écran : montants et quantités en décimaux à point
 * (« 13.80 », « 1.200 ») et identifiants des légumes et des types.
 */
final class CalculComposition
{
    public function __construct(private ComposeurPaniers $composeur) {}

    /**
     * @return array{
     *   reussi: bool,
     *   raison_echec: ?string,
     *   message: ?string,
     *   manque: ?string,
     *   paniers: list<array<string, mixed>>,
     *   reste: list<array<string, mixed>>,
     *   valeur_reste: ?string
     * }
     */
    public function calculer(Periode $periode): array
    {
        $lignesStock = LigneStock::with('legume')->where('periode_id', $periode->id)->get();
        $besoins = BesoinPanier::with('typePanier')->where('periode_id', $periode->id)->get();

        $legumes = [];
        foreach ($lignesStock as $ligne) {
            $legumes[] = new LegumeDisponible(
                id: $ligne->legume->id,
                prixCentimes: Montants::versEntier((string) $ligne->legume->prix_unitaire, 2),
                pasMilliemes: Montants::versEntier((string) $ligne->legume->pas, 3),
                stockMilliemes: Montants::versEntier((string) $ligne->quantite, 3),
            );
        }

        $types = [];
        foreach ($besoins as $besoin) {
            $types[] = new TypeDemande(
                id: $besoin->typePanier->id,
                prixCibleCentimes: Montants::versEntier((string) $besoin->typePanier->prix_cible, 2),
                nombrePaniers: $besoin->nombre_paniers,
            );
        }

        $resultat = $this->composeur->composer($legumes, $types, (int) $periode->tolerance_pourcent);

        if (! $resultat->reussi) {
            $message = FormateurMontant::messageStockTotalInsuffisant($resultat->manqueCentimes ?? 0);

            if ($resultat->raisonEchec === 'quantites_inadaptees') {
                $message = 'Les quantités disponibles ne permettent pas de composer les paniers ; '.$message;
            }

            return [
                'reussi' => false,
                'raison_echec' => $resultat->raisonEchec,
                'message' => $message,
                'manque' => Montants::centimes($resultat->manqueCentimes ?? 0),
                'paniers' => [],
                'reste' => [],
                'valeur_reste' => null,
            ];
        }

        $stockParLegume = $lignesStock->keyBy(fn (LigneStock $ligne): int => $ligne->legume->id);
        $paniers = [];

        foreach ($besoins as $besoin) {
            $type = $besoin->typePanier;
            $legumesDuPanier = [];

            foreach ($resultat->pasParTypeEtLegume[$type->id] ?? [] as $legumeId => $nombrePas) {
                if ($nombrePas === 0) {
                    continue;
                }

                $ligne = $stockParLegume->get($legumeId);

                if ($ligne === null) {
                    throw new LogicException('Une ligne du calcul ne correspond à aucun stock enregistré.');
                }

                $legumesDuPanier[] = [
                    'legume_id' => $ligne->legume->id,
                    'nom' => $ligne->legume->nom,
                    'quantite' => Montants::milliemes($nombrePas * Montants::versEntier((string) $ligne->legume->pas, 3)),
                    'unite' => $ligne->legume->unite,
                ];
            }

            $prixCible = Montants::versEntier((string) $type->prix_cible, 2);
            $valeur = $resultat->valeurPanierCentimes[$type->id];

            $paniers[] = [
                'type_panier_id' => $type->id,
                'nom' => $type->nom,
                'nombre_paniers' => $besoin->nombre_paniers,
                'prix_cible' => Montants::centimes($prixCible),
                'valeur' => Montants::centimes($valeur),
                'ecart' => Montants::centimes($valeur - $prixCible),
                'legumes' => $legumesDuPanier,
            ];
        }

        $reste = [];
        foreach ($lignesStock as $ligne) {
            $reste[] = [
                'legume_id' => $ligne->legume->id,
                'nom' => $ligne->legume->nom,
                'quantite' => Montants::milliemes($resultat->stockRestantMilliemes[$ligne->legume->id] ?? 0),
                'unite' => $ligne->legume->unite,
            ];
        }

        return [
            'reussi' => true,
            'raison_echec' => null,
            'message' => null,
            'manque' => null,
            'paniers' => $paniers,
            'reste' => $reste,
            'valeur_reste' => Montants::centimes(intdiv($resultat->resteValeurMilliemeCentimes + 500, 1_000)),
        ];
    }
}
