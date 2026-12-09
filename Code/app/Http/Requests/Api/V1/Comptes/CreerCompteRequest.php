<?php

namespace App\Http\Requests\Api\V1\Comptes;

use App\Api\Comptes\ComptesDuJardin;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * POST /comptes : { "name": "...", "email": "...", "role": "equipe" }
 * Règles recopiées de App\Http\Controllers\CompteController::store() :
 * adresse comparée en minuscules et unique, rôle parmi les rôles attribuables.
 */
class CreerCompteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $acteur */
        $acteur = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(ComptesDuJardin::rolesAttribuables($acteur))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => "L'adresse e-mail est obligatoire.",
            'email.email' => "L'adresse e-mail n'est pas valide.",
            'email.unique' => 'Cette adresse a déjà un compte.',
            'role.required' => 'Le rôle est obligatoire.',
            'role.in' => "Ce rôle n'existe pas ou vous ne pouvez pas l'attribuer.",
        ];
    }
}
