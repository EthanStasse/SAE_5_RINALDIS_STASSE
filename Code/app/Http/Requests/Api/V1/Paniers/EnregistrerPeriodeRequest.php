<?php

namespace App\Http\Requests\Api\V1\Paniers;

use App\Api\Paniers\EtatPeriode;
use App\Models\Periode;
use App\Support\StructureCourante;
use DateTimeInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création (POST) et modification (PUT/PATCH) d'une période.
 * Règles et messages recopiés de App\Livewire\Paniers\ListePeriodes.
 *
 * - tolerance_pourcent est facultatif à la création (10 % par défaut, comme le site) ;
 * - en PATCH, les champs absents gardent leur valeur actuelle ;
 * - une période dont la composition est validée ne se modifie plus (409).
 */
class EnregistrerPeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $periode = $this->periode();

        if ($periode === null) {
            return (bool) $this->user()?->can('create', Periode::class);
        }

        if (! $this->user()?->can('update', $periode)) {
            return false;
        }

        EtatPeriode::refuserSiValidee($periode);

        return true;
    }

    protected function prepareForValidation(): void
    {
        $periode = $this->periode();

        if ($this->isMethod('PATCH') && $periode !== null) {
            $this->merge([
                'type' => $this->input('type', $periode->type),
                'debut' => $this->input('debut', self::jour($periode->debut)),
                'fin' => $this->input('fin', self::jour($periode->fin)),
                'tolerance_pourcent' => $this->input('tolerance_pourcent', (int) $periode->tolerance_pourcent),
            ]);
        }

        if ($periode === null && ! $this->has('tolerance_pourcent')) {
            $this->merge(['tolerance_pourcent' => 10]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['semaine', 'mois'])],
            'debut' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('periodes', 'debut')
                    ->where('structure_id', app(StructureCourante::class)->id())
                    ->where('type', (string) $this->input('type'))
                    ->ignore($this->periode()?->id),
            ],
            'fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:debut'],
            'tolerance_pourcent' => ['required', 'integer', 'between:0,100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Le type de période est obligatoire.',
            'type.in' => 'Le type de période doit être une semaine ou un mois.',
            'debut.required' => 'La date de début est obligatoire.',
            'debut.date_format' => 'La date de début est invalide.',
            'debut.unique' => 'Une période de ce type commence déjà à cette date.',
            'fin.required' => 'La date de fin est obligatoire.',
            'fin.date_format' => 'La date de fin est invalide.',
            'fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
            'tolerance_pourcent.required' => 'La tolérance est obligatoire.',
            'tolerance_pourcent.integer' => 'La tolérance doit être un nombre entier.',
            'tolerance_pourcent.between' => 'La tolérance doit être comprise entre 0 et 100 %.',
        ];
    }

    /** Date « Y-m-d » d'un attribut date du modèle (cast immutable_date). */
    private static function jour(mixed $date): ?string
    {
        return $date instanceof DateTimeInterface ? $date->format('Y-m-d') : null;
    }

    private function periode(): ?Periode
    {
        $periode = $this->route('periode');

        return $periode instanceof Periode ? $periode : null;
    }
}
