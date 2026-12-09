<?php

namespace App\Http\Controllers\Api\V1\Serres;

use App\Enums\Grandeur;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Serres\ModifierSeuilsRequest;
use App\Models\Serre;
use App\Models\Seuil;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Seuils minimum et maximum d'une serre, par grandeur (EF-C-08).
 * Lecture « voir-serres », modification « gerer-seuils ».
 */
class SeuilController extends Controller
{
    public function show(Serre $serre): JsonResponse
    {
        Gate::authorize('voirSeuils', $serre);

        return $this->reponse($serre);
    }

    /**
     * Remplace tous les seuils de la serre. Logique recopiée de
     * App\Livewire\Serres\ReglageSeuils::enregistrer() : deux bornes vides
     * (ou grandeur absente) = seuil supprimé, sinon créé ou mis à jour.
     */
    public function update(ModifierSeuilsRequest $request, Serre $serre): JsonResponse
    {
        DB::transaction(function () use ($request, $serre): void {
            foreach (Grandeur::cases() as $grandeur) {
                [$minimum, $maximum] = $request->bornes($grandeur);

                if ($minimum === null && $maximum === null) {
                    $serre->seuils()->where('grandeur', $grandeur->value)->delete();

                    continue;
                }

                // structure_id est rempli par le trait AppartientAStructure.
                $serre->seuils()->updateOrCreate(
                    ['grandeur' => $grandeur->value],
                    ['minimum' => $minimum, 'maximum' => $maximum],
                );
            }
        });

        return $this->reponse($serre);
    }

    /** Les trois grandeurs, toujours dans le même ordre ; bornes null = pas de seuil. */
    private function reponse(Serre $serre): JsonResponse
    {
        $existants = $serre->seuils()->get()->keyBy(fn (Seuil $seuil): string => $seuil->grandeur->value);

        $donnees = [];
        foreach (Grandeur::cases() as $grandeur) {
            $seuil = $existants->get($grandeur->value);
            $donnees[] = [
                'grandeur' => $grandeur->value,
                'libelle' => $grandeur->libelle(),
                'unite' => $grandeur->unite(),
                'minimum' => $seuil?->minimum,
                'maximum' => $seuil?->maximum,
            ];
        }

        return response()->json(['serre_id' => $serre->id, 'data' => $donnees]);
    }
}
