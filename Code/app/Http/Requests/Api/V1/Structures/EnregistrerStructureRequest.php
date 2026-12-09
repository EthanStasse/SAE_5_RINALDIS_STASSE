<?php

namespace App\Http\Requests\Api\V1\Structures;

use App\Models\Structure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création (POST) et modification (PUT/PATCH) d'un Jardin, « gerer-structures ».
 *
 * nom_commercial est obligatoire à la création et en PUT ; les autres champs
 * sont facultatifs, et seuls les champs envoyés sont modifiés.
 * BIC, IBAN et ICS sont chiffrés en base et ne sont jamais renvoyés.
 */
class EnregistrerStructureRequest extends FormRequest
{
    /** Champs modifiables par l'API (le logo, fichier, n'est pas géré ici). */
    public const CHAMPS = [
        'nom_commercial', 'raison_sociale', 'siege_social', 'adresse_gestion', 'telephone',
        'email', 'contact_nom', 'site_web', 'siret', 'assujettie_tva', 'bic', 'iban', 'ics',
        'modules_actifs', 'actif',
    ];

    public function authorize(): bool
    {
        $structure = $this->route('structure');

        return $structure instanceof Structure
            ? (bool) $this->user()?->can('update', $structure)
            : (bool) $this->user()?->can('create', Structure::class);
    }

    /** IBAN, BIC et ICS : sans espaces et en majuscules ; SIRET sans espaces. */
    protected function prepareForValidation(): void
    {
        foreach (['bic', 'iban', 'ics'] as $champ) {
            if (is_string($this->input($champ))) {
                $this->merge([$champ => strtoupper(str_replace(' ', '', $this->input($champ)))]);
            }
        }

        if (is_string($this->input('siret'))) {
            $this->merge(['siret' => str_replace(' ', '', $this->input('siret'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creationOuRemplacement = ! $this->isMethod('PATCH');

        return [
            'nom_commercial' => [$creationOuRemplacement ? 'required' : 'sometimes', 'required', 'string', 'max:255'],
            'raison_sociale' => ['nullable', 'string', 'max:255'],
            'siege_social' => ['nullable', 'string', 'max:255'],
            'adresse_gestion' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'contact_nom' => ['nullable', 'string', 'max:255'],
            'site_web' => ['nullable', 'url', 'max:255'],
            'siret' => ['nullable', 'digits:14'],
            'assujettie_tva' => ['sometimes', 'boolean'],
            'bic' => ['nullable', 'regex:/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/'],
            'iban' => ['nullable', 'regex:/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/'],
            'ics' => ['nullable', 'regex:/^[A-Z0-9]{1,35}$/'],
            'modules_actifs' => ['nullable', 'array', 'list'],
            'modules_actifs.*' => ['string', 'max:50', 'distinct'],
            'actif' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom_commercial.required' => 'Le nom commercial est obligatoire.',
            'email.email' => "L'adresse e-mail n'est pas valide.",
            'site_web.url' => "L'adresse du site web n'est pas valide.",
            'siret.digits' => 'Le SIRET doit contenir 14 chiffres.',
            'bic.regex' => "Le BIC n'est pas valide (8 ou 11 caractères).",
            'iban.regex' => "L'IBAN n'est pas valide.",
            'ics.regex' => "L'ICS n'est pas valide.",
        ];
    }
}
