<?php

namespace App\Http\Requests\Api\V1\Serres;

use App\Enums\Grandeur;
use App\Http\Requests\Api\V1\EnregistrerMesureRequest;
use App\Models\Serre;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * PUT /serres/{serre}/seuils : remplace tous les seuils de la serre.
 *
 * Corps : { "temperature": {"minimum": 5, "maximum": 30}, "humidite": {...}, "luminosite": {...} }
 * Une grandeur absente, ou avec ses deux bornes vides, n'a plus de seuil.
 *
 * Règles et messages recopiés de App\Livewire\Serres\ReglageSeuils : plage
 * plausible du capteur, virgule décimale acceptée, minimum < maximum.
 */
class ModifierSeuilsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $serre = $this->route('serre');

        return $serre instanceof Serre && (bool) $this->user()?->can('modifierSeuils', $serre);
    }

    /** On accepte la virgule décimale à la française (« 12,5 »), comme le site. */
    protected function prepareForValidation(): void
    {
        foreach (Grandeur::cases() as $grandeur) {
            $bornes = $this->input($grandeur->value);

            if (! is_array($bornes)) {
                continue;
            }

            foreach (['minimum', 'maximum'] as $borne) {
                if (isset($bornes[$borne]) && is_string($bornes[$borne])) {
                    $bornes[$borne] = trim(str_replace(',', '.', $bornes[$borne]));
                }
            }

            $this->merge([$grandeur->value => $bornes]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $regles = [];

        foreach (Grandeur::cases() as $grandeur) {
            $regles[$grandeur->value] = ['nullable', 'array:minimum,maximum'];

            foreach (['minimum', 'maximum'] as $borne) {
                $regles["{$grandeur->value}.{$borne}"] = [
                    'nullable', 'numeric', EnregistrerMesureRequest::plage($grandeur),
                ];
            }
        }

        return $regles;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (Grandeur::cases() as $grandeur) {
            $plage = "entre {$grandeur->minimumPlausible()} et {$grandeur->maximumPlausible()} {$grandeur->unite()}";
            $messages["{$grandeur->value}.array"] = "Les seuils de « {$grandeur->value} » doivent être un objet {minimum, maximum}.";

            foreach (['minimum', 'maximum'] as $borne) {
                $messages["{$grandeur->value}.{$borne}.numeric"] = "Le {$borne} doit être un nombre.";
                $messages["{$grandeur->value}.{$borne}.between"] = "Le {$borne} doit être compris {$plage}.";
            }
        }

        return $messages;
    }

    /**
     * Le minimum doit être strictement inférieur au maximum (même règle qu'en base).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach (Grandeur::cases() as $grandeur) {
                    [$minimum, $maximum] = $this->bornes($grandeur);

                    if ($minimum !== null && $maximum !== null && $minimum >= $maximum) {
                        $validator->errors()->add(
                            "{$grandeur->value}.maximum",
                            "Le maximum doit être supérieur au minimum ({$grandeur->libelle()}).",
                        );
                    }
                }
            },
        ];
    }

    /**
     * Bornes validées d'une grandeur ; null = pas de borne.
     *
     * @return array{0: ?float, 1: ?float}
     */
    public function bornes(Grandeur $grandeur): array
    {
        $saisie = $this->input($grandeur->value);
        $saisie = is_array($saisie) ? $saisie : [];

        return [self::versNombre($saisie['minimum'] ?? null), self::versNombre($saisie['maximum'] ?? null)];
    }

    private static function versNombre(mixed $valeur): ?float
    {
        if ($valeur === null || trim((string) $valeur) === '') {
            return null;
        }

        return (float) $valeur;
    }
}
