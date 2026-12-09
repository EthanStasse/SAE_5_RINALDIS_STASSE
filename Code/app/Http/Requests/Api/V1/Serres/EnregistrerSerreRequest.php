<?php

namespace App\Http\Requests\Api\V1\Serres;

use App\Models\Serre;
use App\Support\StructureCourante;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création (POST) et modification (PUT/PATCH) d'une serre.
 * Règles et messages recopiés de App\Livewire\Serres\GestionSerres.
 * En PATCH, seuls les champs envoyés sont vérifiés et modifiés.
 */
class EnregistrerSerreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $serre = $this->route('serre');

        return $serre instanceof Serre
            ? (bool) $this->user()?->can('update', $serre)
            : (bool) $this->user()?->can('create', Serre::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $serre = $this->route('serre');
        $presence = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'nom' => [
                $presence, 'string', 'max:100',
                // Le nom est unique dans le Jardin, pas dans toute la base.
                Rule::unique('serres', 'nom')
                    ->where('structure_id', app(StructureCourante::class)->id())
                    ->ignore($serre instanceof Serre ? $serre->id : null),
            ],
            'emplacement' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de la serre est obligatoire.',
            'nom.max' => 'Le nom ne doit pas dépasser 100 caractères.',
            'nom.unique' => 'Une serre porte déjà ce nom dans ce Jardin.',
            'emplacement.max' => "L'emplacement ne doit pas dépasser 255 caractères.",
        ];
    }
}
