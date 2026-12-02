<?php

namespace App\Livewire\Paniers;

use App\Models\BesoinPanier;
use App\Models\TypePanier;
use App\Support\StructureCourante;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class GestionTypesPaniers extends Component
{
    public ?int $typeEnCours = null;

    public bool $formulaireOuvert = false;

    public string $nom = '';

    public string $prixCible = '';

    public ?string $confirmation = null;

    public function mount(): void
    {
        $this->authorize('gerer-paniers');
    }

    public function creer(): void
    {
        $this->authorize('gerer-paniers');
        $this->ouvrirFormulaire(null, '', '');
    }

    public function modifier(int $id): void
    {
        $this->authorize('gerer-paniers');
        $type = TypePanier::findOrFail($id);

        $this->ouvrirFormulaire(
            $type->id,
            $type->nom,
            (string) $type->getRawOriginal('prix_cible'),
        );
    }

    public function enregistrer(): void
    {
        $this->authorize('gerer-paniers');

        $this->nom = trim($this->nom);
        $this->prixCible = str_replace(',', '.', trim($this->prixCible));

        $donnees = $this->validate();
        $id = $this->typeEnCours;
        $type = $id === null ? new TypePanier : TypePanier::findOrFail($id);

        $type->nom = $donnees['nom'];
        $type->prix_cible = $donnees['prixCible'];
        $type->save();

        $this->confirmation = $id === null
            ? "Le type de panier « {$type->nom} » a été ajouté."
            : "Le type de panier « {$type->nom} » a été modifié.";
        $this->annuler();
    }

    public function supprimer(int $id): void
    {
        $this->authorize('gerer-paniers');
        $type = TypePanier::findOrFail($id);

        if (BesoinPanier::where('type_panier_id', $type->id)->exists()) {
            $this->addError(
                'suppression',
                "Le type de panier « {$type->nom} » est utilisé dans les besoins d’une période et ne peut pas être supprimé.",
            );

            return;
        }

        $type->delete();
        $this->confirmation = "Le type de panier « {$type->nom} » a été supprimé.";
    }

    public function annuler(): void
    {
        $this->reset(['typeEnCours', 'formulaireOuvert', 'nom', 'prixCible']);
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
                Rule::unique('types_paniers', 'nom')
                    ->where('structure_id', app(StructureCourante::class)->id())
                    ->ignore($this->typeEnCours),
            ],
            'prixCible' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'nom.required' => 'Le nom du type de panier est obligatoire.',
            'nom.max' => 'Le nom du type de panier ne doit pas dépasser 100 caractères.',
            'nom.unique' => 'Un type de panier porte déjà ce nom dans ce Jardin.',
            'prixCible.required' => 'Le prix cible est obligatoire.',
            'prixCible.numeric' => 'Le prix cible doit être un nombre.',
            'prixCible.decimal' => 'Le prix cible ne peut pas avoir plus de deux décimales.',
            'prixCible.gt' => 'Le prix cible doit être strictement positif.',
        ];
    }

    public function render(): View
    {
        return view('livewire.paniers.gestion-types-paniers', [
            'types' => TypePanier::orderBy('nom')->get(),
            'peutGerer' => auth()->user()?->can('gerer-paniers') ?? false,
        ]);
    }

    private function ouvrirFormulaire(?int $id, string $nom, string $prixCible): void
    {
        $this->resetValidation();
        $this->confirmation = null;
        $this->typeEnCours = $id;
        $this->nom = $nom;
        $this->prixCible = $prixCible;
        $this->formulaireOuvert = true;
    }
}
