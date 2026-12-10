<?php

namespace App\Http\Requests\Api\V1\Comptes;

use App\Api\Comptes\ComptesDuJardin;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /comptes/{compte}/roles : { "roles": ["equipe"] }
 * Remplace les rôles du compte dans le Jardin courant, sans toucher à ceux
 * qu'il a dans d'autres Jardins. Au moins un rôle : pour retirer le compte du
 * Jardin, utiliser DELETE /comptes/{compte}.
 */
class ModifierRolesCompteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $acteur */
        $acteur = $this->user();

        if (! $acteur->can('viewAny', User::class)) {
            return false;
        }

        $compte = ComptesDuJardin::trouver($this->route('compte'));

        abort_if($compte->is($acteur), 403, 'Vous ne pouvez pas modifier vos propres rôles.');
        ComptesDuJardin::refuserSiHorsDePortee($acteur, $compte);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $acteur */
        $acteur = $this->user();

        return [
            'roles' => ['required', 'array', 'list', 'min:1'],
            'roles.*' => ['required', 'string', 'distinct', Rule::in(ComptesDuJardin::rolesAttribuables($acteur))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'roles.required' => 'Au moins un rôle est obligatoire (pour retirer le compte du Jardin, utilisez DELETE).',
            'roles.min' => 'Au moins un rôle est obligatoire (pour retirer le compte du Jardin, utilisez DELETE).',
            'roles.*.distinct' => 'Ce rôle apparaît deux fois.',
            'roles.*.in' => "Ce rôle n'existe pas ou vous ne pouvez pas l'attribuer.",
        ];
    }
}
