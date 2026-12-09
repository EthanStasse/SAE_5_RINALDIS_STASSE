<?php

namespace App\Http\Requests\Api\V1\Serres;

use App\Models\Boitier;
use App\Support\StructureCourante;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création (POST) et changement de nom (PUT/PATCH) d'un boîtier.
 * Règles et messages recopiés de App\Livewire\Serres\GestionBoitiers.
 */
class EnregistrerBoitierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $boitier = $this->route('boitier');

        return $boitier instanceof Boitier
            ? (bool) $this->user()?->can('update', $boitier)
            : (bool) $this->user()?->can('create', Boitier::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $boitier = $this->route('boitier');

        return [
            'nom' => [
                'required', 'string', 'max:100',
                // Même règle que la base : nom unique dans le Jardin.
                Rule::unique('boitiers', 'nom')
                    ->where('structure_id', app(StructureCourante::class)->id())
                    ->ignore($boitier instanceof Boitier ? $boitier->id : null),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom du boîtier est obligatoire.',
            'nom.max' => 'Le nom ne doit pas dépasser 100 caractères.',
            'nom.unique' => 'Un boîtier porte déjà ce nom dans ce Jardin.',
        ];
    }
}
