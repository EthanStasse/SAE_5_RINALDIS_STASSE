<?php

namespace App\Livewire\Paniers;

use App\Models\Legume;
use App\Models\LigneStock;
use App\Support\StructureCourante;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class GestionLegumes extends Component
{
    public ?int $legumeEnCours = null;

    public bool $formulaireOuvert = false;

    public string $nom = '';

    public string $unite = '';

    public string $prixUnitaire = '';

    public string $pas = '';

    public ?string $confirmation = null;

    public function mount(): void
    {
        $this->authorize('gerer-paniers');
    }

    public function creer(): void
    {
        $this->authorize('gerer-paniers');
        $this->ouvrirFormulaire(null, '', 'kg', '', '0.100');
    }

    public function modifier(int $id): void
    {
        $this->authorize('gerer-paniers');
        $legume = Legume::findOrFail($id);

        $this->ouvrirFormulaire(
            $legume->id,
            $legume->nom,
            $legume->unite,
            (string) $legume->getRawOriginal('prix_unitaire'),
            (string) $legume->getRawOriginal('pas'),
        );
    }

    public function enregistrer(): void
    {
        $this->authorize('gerer-paniers');

        $this->nom = trim($this->nom);
        $this->unite = trim($this->unite);
        $this->prixUnitaire = str_replace(',', '.', trim($this->prixUnitaire));
        $this->pas = str_replace(',', '.', trim($this->pas));

        $donnees = $this->validate();
        $id = $this->legumeEnCours;
        $legume = $id === null ? new Legume : Legume::findOrFail($id);

        $legume->nom = $donnees['nom'];
        $legume->unite = $donnees['unite'];
        $legume->prix_unitaire = $donnees['prixUnitaire'];
        $legume->pas = $donnees['pas'];
        $legume->save();

        $this->confirmation = $id === null
            ? "Le légume « {$legume->nom} » a été ajouté."
            : "Le légume « {$legume->nom} » a été modifié.";
        $this->annuler();
    }

    public function supprimer(int $id): void
    {
        $this->authorize('gerer-paniers');
        $legume = Legume::findOrFail($id);

        if (LigneStock::where('legume_id', $legume->id)->exists()) {
            $this->addError(
                'suppression',
                "Le légume « {$legume->nom} » est utilisé dans le stock d’une période et ne peut pas être supprimé.",
            );

            return;
        }

        $legume->delete();
        $this->confirmation = "Le légume « {$legume->nom} » a été supprimé.";
    }

    public function annuler(): void
    {
        $this->reset(['legumeEnCours', 'formulaireOuvert', 'nom', 'unite', 'prixUnitaire', 'pas']);
        $this->resetValidation();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nom' => [
                'required',
                'string',
                'max:100',
                Rule::unique('legumes', 'nom')
                    ->where('structure_id', app(StructureCourante::class)->id())
                    ->ignore($this->legumeEnCours),
            ],
            'unite' => ['required', 'string', 'max:20'],
            'prixUnitaire' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'pas' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'nom.required' => 'Le nom du légume est obligatoire.',
            'nom.max' => 'Le nom du légume ne doit pas dépasser 100 caractères.',
            'nom.unique' => 'Un légume porte déjà ce nom dans ce Jardin.',
            'unite.required' => 'L’unité du légume est obligatoire.',
            'unite.max' => 'L’unité ne doit pas dépasser 20 caractères.',
            'prixUnitaire.required' => 'Le prix unitaire est obligatoire.',
            'prixUnitaire.numeric' => 'Le prix unitaire doit être un nombre.',
            'prixUnitaire.decimal' => 'Le prix unitaire ne peut pas avoir plus de deux décimales.',
            'prixUnitaire.gt' => 'Le prix unitaire doit être strictement positif.',
            'pas.required' => 'Le pas de distribution est obligatoire.',
            'pas.numeric' => 'Le pas de distribution doit être un nombre.',
            'pas.decimal' => 'Le pas de distribution ne peut pas avoir plus de trois décimales.',
            'pas.gt' => 'Le pas de distribution doit être strictement positif.',
        ];
    }

    public function render(): View
    {
        return view('livewire.paniers.gestion-legumes', [
            'legumes' => Legume::orderBy('nom')->get(),
            'peutGerer' => auth()->user()?->can('gerer-paniers') ?? false,
        ]);
    }

    private function ouvrirFormulaire(
        ?int $id,
        string $nom,
        string $unite,
        string $prixUnitaire,
        string $pas,
    ): void {
        $this->resetValidation();
        $this->confirmation = null;
        $this->legumeEnCours = $id;
        $this->nom = $nom;
        $this->unite = $unite;
        $this->prixUnitaire = $prixUnitaire;
        $this->pas = $pas;
        $this->formulaireOuvert = true;
    }
}
