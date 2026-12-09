<?php

namespace App\Http\Requests\Api\V1\Paniers;

use App\Models\Legume;
use App\Support\StructureCourante;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création (POST) et modification (PUT/PATCH) d'un légume.
 * Règles, messages et virgule décimale recopiés de App\Livewire\Paniers\GestionLegumes.
 * En PATCH, les champs absents gardent leur valeur actuelle.
 */
class EnregistrerLegumeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $legume = $this->legume();

        return $legume !== null
            ? (bool) $this->user()?->can('update', $legume)
            : (bool) $this->user()?->can('create', Legume::class);
    }

    protected function prepareForValidation(): void
    {
        $legume = $this->legume();

        if ($this->isMethod('PATCH') && $legume !== null) {
            $this->merge([
                'nom' => $this->input('nom', $legume->nom),
                'unite' => $this->input('unite', $legume->unite),
                'prix_unitaire' => $this->input('prix_unitaire', $legume->getRawOriginal('prix_unitaire')),
                'pas' => $this->input('pas', $legume->getRawOriginal('pas')),
            ]);
        }

        foreach (['prix_unitaire', 'pas'] as $champ) {
            if (is_string($this->input($champ))) {
                $this->merge([$champ => str_replace(',', '.', trim($this->input($champ)))]);
            }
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
                Rule::unique('legumes', 'nom')
                    ->where('structure_id', app(StructureCourante::class)->id())
                    ->ignore($this->legume()?->id),
            ],
            'unite' => ['required', 'string', 'max:20'],
            'prix_unitaire' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'pas' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom du légume est obligatoire.',
            'nom.max' => 'Le nom du légume ne doit pas dépasser 100 caractères.',
            'nom.unique' => 'Un légume porte déjà ce nom dans ce Jardin.',
            'unite.required' => 'L’unité du légume est obligatoire.',
            'unite.max' => 'L’unité ne doit pas dépasser 20 caractères.',
            'prix_unitaire.required' => 'Le prix unitaire est obligatoire.',
            'prix_unitaire.numeric' => 'Le prix unitaire doit être un nombre.',
            'prix_unitaire.decimal' => 'Le prix unitaire ne peut pas avoir plus de deux décimales.',
            'prix_unitaire.gt' => 'Le prix unitaire doit être strictement positif.',
            'pas.required' => 'Le pas de distribution est obligatoire.',
            'pas.numeric' => 'Le pas de distribution doit être un nombre.',
            'pas.decimal' => 'Le pas de distribution ne peut pas avoir plus de trois décimales.',
            'pas.gt' => 'Le pas de distribution doit être strictement positif.',
        ];
    }

    private function legume(): ?Legume
    {
        $legume = $this->route('legume');

        return $legume instanceof Legume ? $legume : null;
    }
}
