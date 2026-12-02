<?php

namespace App\Livewire\Paniers;

use App\Models\Periode;
use App\Support\StructureCourante;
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
            ],
            'fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:debut'],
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
