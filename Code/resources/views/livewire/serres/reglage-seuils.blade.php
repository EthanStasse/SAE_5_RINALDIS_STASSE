<div class="space-y-6">
    <div>
        <a href="{{ route('serres.index') }}" class="action-link">← Serres</a>
        <h1 class="page-title mt-2">Seuils de la serre « {{ $serre->nom }} »</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">
            Une alerte est déclenchée quand une grandeur sort de son seuil sur deux mesures consécutives.
            Laissez un champ vide pour ne pas fixer cette borne.
        </p>
    </div>

    @if ($confirmation)
        <p class="alert alert-success" role="status">{{ $confirmation }}</p>
    @endif

    <form wire:submit="enregistrer" class="card space-y-4 p-5">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Grandeur</th>
                    <th scope="col">Minimum</th>
                    <th scope="col">Maximum</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($grandeurs as $grandeur)
                    <tr wire:key="seuil-{{ $grandeur->value }}" class="align-top">
                        <th scope="row" class="font-medium">
                            {{ $grandeur->libelle() }}
                            <span class="block text-xs font-normal text-[var(--text-muted)]">
                                plage : {{ $grandeur->minimumPlausible() }} à {{ $grandeur->maximumPlausible() }} {{ $grandeur->unite() }}
                            </span>
                        </th>
                        @foreach (['minimum', 'maximum'] as $borne)
                            <td>
                                <label for="{{ $grandeur->value }}-{{ $borne }}" class="sr-only">{{ ucfirst($borne) }} — {{ $grandeur->libelle() }}</label>
                                <div class="flex items-center gap-2">
                                    <input id="{{ $grandeur->value }}-{{ $borne }}" type="text" inputmode="decimal"
                                           wire:model="valeurs.{{ $grandeur->value }}.{{ $borne }}"
                                           class="field-input w-28">
                                    <span class="text-[var(--text-muted)]">{{ $grandeur->unite() }}</span>
                                </div>
                                @error("valeurs.{$grandeur->value}.{$borne}")
                                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                                @enderror
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <button type="submit" class="btn btn-primary">Enregistrer les seuils</button>
    </form>
</div>
