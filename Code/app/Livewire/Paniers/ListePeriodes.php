<?php

namespace App\Livewire\Paniers;

use App\Models\Periode;
use App\Support\StructureCourante;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ListePeriodes extends Component
{
    public string $type = 'mois';

    public string $debut = '';

    public string $fin = '';

    public string $tolerancePourcent = '10';

    public ?string $confirmation = null;

    public function mount(): void
    {
        $this->authorize('voir-paniers');
        $this->debut = now()->startOfMonth()->toDateString();
        $this->fin = now()->endOfMonth()->toDateString();
    }

    /** Au changement de type : les dates recouvrent la période de la date de début. */
    public function updatedType(): void
    {
        $this->recalculerDates();
    }

    /** Au changement de début : calage sur le début de période, fin recalculée. */
    public function updatedDebut(): void
    {
        $this->recalculerDates();
    }

    /**
     * Recalcule début et fin pour couvrir exactement la période (semaine du lundi
     * au dimanche, ou mois entier) à partir de la date de début saisie.
     */
    private function recalculerDates(): void
    {
        try {
            $date = Carbon::createFromFormat('Y-m-d', $this->debut);
        } catch (\Exception) {
            return; // saisie incomplète : on ne recalcule rien
        }

        $this->debut = $this->debutDePeriode($date)->toDateString();
        $this->fin = $this->finDePeriode($date)->toDateString();
    }

    private function debutDePeriode(Carbon $date): Carbon
    {
        return $this->type === 'semaine'
            ? $date->copy()->startOfWeek(Carbon::MONDAY)
            : $date->copy()->startOfMonth();
    }

    private function finDePeriode(Carbon $date): Carbon
    {
        return $this->type === 'semaine'
            ? $date->copy()->endOfWeek(Carbon::SUNDAY)
            : $date->copy()->endOfMonth();
    }

    public function creer(): void
    {
        $this->authorize('gerer-paniers');
        $this->tolerancePourcent = trim($this->tolerancePourcent);

        $donnees = $this->validate();
        Periode::create([
            'type' => $donnees['type'],
            'debut' => $donnees['debut'],
            'fin' => $donnees['fin'],
            'tolerance_pourcent' => $donnees['tolerancePourcent'],
        ]);

        $this->confirmation = 'La période a été créée.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['semaine', 'mois'])],
            'debut' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('periodes', 'debut')
                    ->where('structure_id', app(StructureCourante::class)->id())
                    ->where('type', $this->type),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $date = Carbon::parse((string) $value);
                    if (! $date->isSameDay($this->debutDePeriode($date))) {
                        $fail($this->type === 'semaine'
                            ? 'Pour une période hebdomadaire, la date de début doit être un lundi.'
                            : 'Pour une période mensuelle, la date de début doit être le premier jour du mois.');
                    }
                },
            ],
            'fin' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:debut',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $debut = Carbon::parse($this->debut);
                    if (! Carbon::parse((string) $value)->isSameDay($this->finDePeriode($debut))) {
                        $fail($this->type === 'semaine'
                            ? 'Pour une période hebdomadaire, la date de fin doit être le dimanche de la semaine du début.'
                            : 'Pour une période mensuelle, la date de fin doit être le dernier jour du mois du début.');
                    }
                },
            ],
            'tolerancePourcent' => ['required', 'integer', 'between:0,100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'type.in' => 'Le type de période doit être une semaine ou un mois.',
            'debut.required' => 'La date de début est obligatoire.',
            'debut.date_format' => 'La date de début est invalide.',
            'debut.unique' => 'Une période de ce type commence déjà à cette date.',
            'fin.required' => 'La date de fin est obligatoire.',
            'fin.date_format' => 'La date de fin est invalide.',
            'fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
            'tolerancePourcent.required' => 'La tolérance est obligatoire.',
            'tolerancePourcent.integer' => 'La tolérance doit être un nombre entier.',
            'tolerancePourcent.between' => 'La tolérance doit être comprise entre 0 et 100 %.',
        ];
    }

    public function render(): View
    {
        return view('livewire.paniers.liste-periodes', [
            'periodes' => Periode::orderByDesc('debut')->orderByDesc('id')->get(),
            'peutGerer' => auth()->user()?->can('gerer-paniers') ?? false,
        ]);
    }
}
