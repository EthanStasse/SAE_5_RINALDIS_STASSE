<?php

namespace App\Http\Requests\Api\V1\Comptes;

use App\Api\Comptes\ComptesDuJardin;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PATCH /comptes/{compte} : { "name": "...", "actif": false }
 * L'adresse e-mail ne se change pas ici (elle sert à la connexion).
 * Compte d'un autre Jardin : 404 ; règles de moindre privilège : 403.
 */
class ModifierCompteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $acteur */
        $acteur = $this->user();

        if (! $acteur->can('viewAny', User::class)) {
            return false;
        }

        $compte = ComptesDuJardin::trouver($this->route('compte'));
        ComptesDuJardin::refuserSiHorsDePortee($acteur, $compte, compteGlobal: true);

        abort_if(
            $compte->is($acteur) && $this->has('actif'),
            403,
            'Vous ne pouvez pas désactiver votre propre compte.',
        );

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'actif' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'actif.boolean' => '« actif » doit valoir true ou false.',
        ];
    }
}
