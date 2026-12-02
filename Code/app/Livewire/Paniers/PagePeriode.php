<?php

namespace App\Livewire\Paniers;

use App\Models\BesoinPanier;
use App\Models\Composition;
use App\Models\Legume;
use App\Models\LigneStock;
use App\Models\Periode;
use App\Models\TypePanier;
use App\Paniers\ComposeurPaniers;
use App\Paniers\FormateurMontant;
use App\Paniers\LegumeDisponible;
use App\Paniers\TypeDemande;
use App\Paniers\ValiderComposition;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class PagePeriode extends Component
{
    public int $periodeId;

    /** @var array<int, string> */
    public array $quantitesStock = [];

    /** @var array<int, string> */
    public array $nombrePaniers = [];

    /**
     * @var array{
     *   reussi: bool,
     *   messageEchec: ?string,
     *   types: list<array{
     *     nom: string,
     *     prixCible: string,
     *     valeur: string,
     *     ecart: string,
     *     legumes: list<array{nom: string, quantite: string, unite: string}>
     *   }>,
     *   reste: list<array{nom: string, quantite: string, unite: string}>,
     *   valeurReste: string
     * }|null
     */
    public ?array $resultat = null;

    public ?string $confirmation = null;

    public bool $estValidee = false;

    public function mount(int $periodeId): void
    {
        $this->authorize('voir-paniers');
        $this->periodeId = $periodeId;
        $this->periode();
        $this->estValidee = Composition::where('periode_id', $periodeId)
            ->whereNotNull('valide_le')
            ->exists();

        foreach (Legume::orderBy('nom')->get() as $legume) {
            $stock = LigneStock::where('periode_id', $this->periodeId)
                ->where('legume_id', $legume->id)
                ->value('quantite');
            $this->quantitesStock[$legume->id] = $stock === null ? '' : (string) $stock;
        }

        foreach (TypePanier::orderBy('nom')->get() as $type) {
            $nombre = BesoinPanier::where('periode_id', $this->periodeId)
                ->where('type_panier_id', $type->id)
                ->value('nombre_paniers');
            $this->nombrePaniers[$type->id] = $nombre === null ? '' : (string) $nombre;
        }
    }

    public function enregistrerDonnees(): void
    {
        $this->authorize('gerer-paniers');
        abort_if($this->estValidee, 403);
        foreach ($this->quantitesStock as $id => $quantite) {
            $this->quantitesStock[$id] = str_replace(',', '.', trim((string) $quantite));
        }

        $donnees = $this->validate();
        $periode = $this->periode();

        DB::transaction(function () use ($donnees, $periode): void {
            foreach ($donnees['quantitesStock'] as $id => $quantite) {
                $legume = Legume::findOrFail((int) $id);
                $ligne = LigneStock::firstOrNew([
                    'periode_id' => $periode->id,
                    'legume_id' => $legume->id,
                ]);
                $ligne->setAttribute(
                    'quantite',
                    $quantite === null || trim((string) $quantite) === ''
                        ? '0'
                        : str_replace(',', '.', trim((string) $quantite)),
                );
                $ligne->save();
            }

            foreach ($donnees['nombrePaniers'] as $id => $nombre) {
                $type = TypePanier::findOrFail((int) $id);
                $besoin = BesoinPanier::where('periode_id', $periode->id)
                    ->where('type_panier_id', $type->id)
                    ->first();

                if ($nombre === null || trim((string) $nombre) === '' || (int) $nombre === 0) {
                    $besoin?->delete();

                    continue;
                }

                $besoin ??= new BesoinPanier([
                    'periode_id' => $periode->id,
                    'type_panier_id' => $type->id,
                ]);
                $besoin->nombre_paniers = (int) $nombre;
                $besoin->save();
            }
        });

        $this->resultat = null;
        $this->confirmation = 'Le stock et les besoins ont été enregistrés.';
    }

    public function calculer(): void
    {
        $this->authorize('gerer-paniers');
        abort_if($this->estValidee, 403);
        $periode = $this->periode();
        $lignesStock = LigneStock::with('legume')
            ->where('periode_id', $periode->id)
            ->get();
        $besoins = BesoinPanier::with('typePanier')
            ->where('periode_id', $periode->id)
            ->get();

        $legumesDisponibles = [];

        foreach ($lignesStock as $ligne) {
            $legume = $ligne->legume;
            $legumesDisponibles[] = new LegumeDisponible(
                id: $legume->id,
                prixCentimes: $this->decimalEnEntier((string) $legume->prix_unitaire, 2),
                pasMilliemes: $this->decimalEnEntier((string) $legume->pas, 3),
                stockMilliemes: $this->decimalEnEntier((string) $ligne->quantite, 3),
            );
        }

        $typesDemandes = [];

        foreach ($besoins as $besoin) {
            $typesDemandes[] = new TypeDemande(
                id: $besoin->typePanier->id,
                prixCibleCentimes: $this->decimalEnEntier((string) $besoin->typePanier->prix_cible, 2),
                nombrePaniers: $besoin->nombre_paniers,
            );
        }

        $composition = app(ComposeurPaniers::class)->composer(
            $legumesDisponibles,
            $typesDemandes,
            (int) $periode->tolerance_pourcent,
        );

        if (! $composition->reussi) {
            $message = FormateurMontant::messageStockTotalInsuffisant($composition->manqueCentimes ?? 0);

            if ($composition->raisonEchec === 'quantites_inadaptees') {
                $message = 'Les quantités disponibles ne permettent pas de composer les paniers ; '.$message;
            }

            $this->resultat = [
                'reussi' => false,
                'messageEchec' => $message,
                'types' => [],
                'reste' => [],
                'valeurReste' => '',
            ];

            return;
        }

        $typesResultat = [];
        $legumesParId = $lignesStock->keyBy(fn (LigneStock $ligne): int => $ligne->legume->id);

        foreach ($besoins as $besoin) {
            $type = $besoin->typePanier;
            $pasParLegume = $composition->pasParTypeEtLegume[$type->id] ?? [];
            $legumesDuPanier = [];

            foreach ($pasParLegume as $legumeId => $nombrePas) {
                if ($nombrePas === 0) {
                    continue;
                }

                $ligne = $legumesParId->get($legumeId);
                abort_if($ligne === null, 404);

                $legumesDuPanier[] = [
                    'nom' => $ligne->legume->nom,
                    'quantite' => $this->formaterMilliemes(
                        $nombrePas * $this->decimalEnEntier((string) $ligne->legume->pas, 3),
                    ),
                    'unite' => $ligne->legume->unite,
                ];
            }

            $valeur = $composition->valeurPanierCentimes[$type->id];
            $ecart = $valeur - $this->decimalEnEntier((string) $type->prix_cible, 2);

            $typesResultat[] = [
                'nom' => $type->nom,
                'prixCible' => $this->formaterMontant($this->decimalEnEntier((string) $type->prix_cible, 2)),
                'valeur' => $this->formaterMontant($valeur),
                'ecart' => $this->formaterEcart($ecart),
                'legumes' => $legumesDuPanier,
            ];
        }

        $reste = [];

        foreach ($lignesStock as $ligne) {
            $reste[] = [
                'nom' => $ligne->legume->nom,
                'quantite' => $this->formaterMilliemes(
                    $composition->stockRestantMilliemes[$ligne->legume->id] ?? 0,
                ),
                'unite' => $ligne->legume->unite,
            ];
        }

        $this->resultat = [
            'reussi' => true,
            'messageEchec' => null,
            'types' => $typesResultat,
            'reste' => $reste,
            'valeurReste' => $this->formaterMontant(intdiv($composition->resteValeurMilliemeCentimes + 500, 1_000)),
        ];
    }

    public function valider(): void
    {
        $this->authorize('gerer-paniers');
        abort_if($this->estValidee, 403);

        app(ValiderComposition::class)->valider($this->periode(), auth()->user());

        $this->estValidee = true;
        $this->confirmation = 'La composition a été validée.';
        $this->resultat = null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'quantitesStock' => ['array'],
            'quantitesStock.*' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:9999999.999'],
            'nombrePaniers' => ['array'],
            'nombrePaniers.*' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'quantitesStock.*.numeric' => 'La quantité doit être un nombre.',
            'quantitesStock.*.decimal' => 'La quantité ne peut pas avoir plus de trois décimales.',
            'quantitesStock.*.min' => 'La quantité ne peut pas être négative.',
            'quantitesStock.*.max' => 'La quantité dépasse la limite autorisée.',
            'nombrePaniers.*.integer' => 'Le nombre de paniers doit être un nombre entier.',
            'nombrePaniers.*.min' => 'Le nombre de paniers ne peut pas être négatif.',
            'nombrePaniers.*.max' => 'Le nombre de paniers dépasse la limite autorisée.',
        ];
    }

    public function render(): View
    {
        $periode = $this->periode();

        return view('livewire.paniers.page-periode', [
            'periode' => $periode,
            'legumes' => Legume::orderBy('nom')->get(),
            'types' => TypePanier::orderBy('nom')->get(),
            'stocksEnregistres' => LigneStock::where('periode_id', $periode->id)->get()->keyBy('legume_id'),
            'besoinsEnregistres' => BesoinPanier::where('periode_id', $periode->id)->get()->keyBy('type_panier_id'),
            'peutGerer' => auth()->user()?->can('gerer-paniers') ?? false,
        ]);
    }

    private function periode(): Periode
    {
        return Periode::findOrFail($this->periodeId);
    }

    private function decimalEnEntier(string $nombre, int $decimales): int
    {
        [$entier, $fraction] = array_pad(explode('.', $nombre, 2), 2, '');
        $fraction = str_pad(substr($fraction, 0, $decimales), $decimales, '0');

        return ((int) $entier * (10 ** $decimales)) + (int) $fraction;
    }

    private function formaterMontant(int $centimes): string
    {
        return sprintf('%d,%02d €', intdiv($centimes, 100), $centimes % 100);
    }

    private function formaterEcart(int $centimes): string
    {
        if ($centimes < 0) {
            return '−'.$this->formaterMontant(abs($centimes));
        }

        return '+'.$this->formaterMontant($centimes);
    }

    private function formaterMilliemes(int $milliemes): string
    {
        $fraction = rtrim(str_pad((string) ($milliemes % 1_000), 3, '0', STR_PAD_LEFT), '0');

        return intdiv($milliemes, 1_000).($fraction === '' ? '' : ','.$fraction);
    }
}
