<?php

namespace App\Http\Requests\Api\V1\Paniers;

use App\Models\TypePanier;
use App\Support\StructureCourante;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création (POST) et modification (PUT/PATCH) d'un type de panier.
 * Règles, messages et virgule décimale recopiés de App\Livewire\Paniers\GestionTypesPaniers.
 * En PATCH, les champs absents gardent leur valeur actuelle.
 */
class EnregistrerTypePanierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->typePanier();

        return $type !== null
            ? (bool) $this->user()?->can('update', $type)
            : (bool) $this->user()?->can('create', TypePanier::class);
    }

    protected function prepareForValidation(): void
    {
        $type = $this->typePanier();

        if ($this->isMethod('PATCH') && $type !== null) {
            $this->merge([
                'nom' => $this->input('nom', $type->nom),
                'prix_cible' => $this->input('prix_cible', $type->getRawOriginal('prix_cible')),
            ]);
        }

        if (is_string($this->input('prix_cible'))) {
            $this->merge(['prix_cible' => str_replace(',', '.', trim($this->input('prix_cible')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nom' => [
                'required', 'string', 'max:100',
                Rule::unique('types_paniers', 'nom')
                    ->where('structure_id', app(StructureCourante::class)->id())
                    ->ignore($this->typePanier()?->id),
            ],
            'prix_cible' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom du type de panier est obligatoire.',
            'nom.max' => 'Le nom du type de panier ne doit pas dépasser 100 caractères.',
            'nom.unique' => 'Un type de panier porte déjà ce nom dans ce Jardin.',
            'prix_cible.required' => 'Le prix cible est obligatoire.',
            'prix_cible.numeric' => 'Le prix cible doit être un nombre.',
            'prix_cible.decimal' => 'Le prix cible ne peut pas avoir plus de deux décimales.',
            'prix_cible.gt' => 'Le prix cible doit être strictement positif.',
        ];
    }

    private function typePanier(): ?TypePanier
    {
        $type = $this->route('type');

        return $type instanceof TypePanier ? $type : null;
    }
}
