<?php

namespace App\Paniers;

use App\Models\Composition;
use App\Models\LigneComposition;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ValiderComposition
{
    public function __construct(private ComposeurPaniers $composeur) {}

    public function valider(Periode $periode, User $auteur): Composition
    {
        $existante = Composition::where('periode_id', $periode->id)
            ->whereNotNull('valide_le')
            ->first();

        if ($existante !== null) {
            return $existante;
        }

        return DB::transaction(function () use ($periode, $auteur): Composition {
            $lignesStock = LigneStock::with('legume')
                ->where('periode_id', $periode->id)
                ->get();
            $besoins = $periode->besoins()->with('typePanier')->get();

            $legumes = [];
            foreach ($lignesStock as $ligne) {
                $legumes[] = new LegumeDisponible(
                    id: $ligne->legume->id,
                    prixCentimes: $this->decimalEnEntier((string) $ligne->legume->prix_unitaire, 2),
                    pasMilliemes: $this->decimalEnEntier((string) $ligne->legume->pas, 3),
                    stockMilliemes: $this->decimalEnEntier((string) $ligne->quantite, 3),
                );
            }

            $types = [];
            foreach ($besoins as $besoin) {
                $types[] = new TypeDemande(
                    id: $besoin->typePanier->id,
                    prixCibleCentimes: $this->decimalEnEntier((string) $besoin->typePanier->prix_cible, 2),
                    nombrePaniers: $besoin->nombre_paniers,
                );
            }

            $resultat = $this->composeur->composer(
                $legumes,
                $types,
                (int) $periode->tolerance_pourcent,
            );

            if (! $resultat->reussi) {
                throw new RuntimeException('La composition ne peut pas être validée : le stock ou les besoins ne permettent pas son calcul.');
            }

            $composition = Composition::create([
                'periode_id' => $periode->id,
                'tolerance_pourcent' => $periode->tolerance_pourcent,
            ]);

            $legumesParId = $lignesStock->keyBy(fn (LigneStock $ligne): int => $ligne->legume->id);
            foreach ($besoins as $besoin) {
                $pasParLegume = $resultat->pasParTypeEtLegume[$besoin->typePanier->id] ?? [];
                foreach ($pasParLegume as $legumeId => $nombrePas) {
                    if ($nombrePas === 0) {
                        continue;
                    }

                    $ligneStock = $legumesParId->get($legumeId);
                    if ($ligneStock === null) {
                        throw new RuntimeException('Une ligne du calcul ne correspond à aucun stock enregistré.');
                    }

                    LigneComposition::create([
                        'composition_id' => $composition->id,
                        'type_panier_id' => $besoin->typePanier->id,
                        'legume_id' => $legumeId,
                        'quantite' => sprintf(
                            '%s.%03d',
                            intdiv($nombrePas * $this->decimalEnEntier((string) $ligneStock->legume->pas, 3), 1_000),
                            ($nombrePas * $this->decimalEnEntier((string) $ligneStock->legume->pas, 3)) % 1_000,
                        ),
                        'nombre_paniers' => $besoin->nombre_paniers,
                        'prix_cible' => $besoin->typePanier->getRawOriginal('prix_cible'),
                        'prix_unitaire' => $ligneStock->legume->getRawOriginal('prix_unitaire'),
                    ]);
                }
            }

            $composition->valide_le = now();
            $composition->valide_par = $auteur->id;
            $composition->save();

            return $composition;
        });
    }

    private function decimalEnEntier(string $nombre, int $decimales): int
    {
        [$entier, $fraction] = array_pad(explode('.', $nombre, 2), 2, '');
        $fraction = str_pad(substr($fraction, 0, $decimales), $decimales, '0');

        return ((int) $entier * (10 ** $decimales)) + (int) $fraction;
    }
}
