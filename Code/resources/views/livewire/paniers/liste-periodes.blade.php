<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">Périodes de paniers</h1>
    </div>

    <nav class="flex flex-wrap items-center gap-3" aria-label="Gestion des paniers">
        @if ($peutGerer)
            <a href="{{ route('paniers.legumes') }}" class="btn btn-secondary">Gérer les légumes</a>
            <a href="{{ route('paniers.types') }}" class="btn btn-secondary">Gérer les types de paniers</a>
        @endif

        @can('voir-paniers')
            <a href="{{ route('paniers.historique') }}" class="btn btn-secondary">Voir l’historique des compositions</a>
        @endcan
    </nav>

    @if ($confirmation)
        <p class="alert alert-success" role="status">{{ $confirmation }}</p>
    @endif

    @if ($peutGerer)
        <form wire:submit="creer" class="card space-y-4 p-5">
            <h2 class="section-title">Créer une période</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="type" class="field-label">Type de période</label>
                    <select id="type" wire:model.live="type" required class="field-input mt-1">
                        <option value="semaine">Semaine</option>
                        <option value="mois">Mois</option>
                    </select>
                    @error('type')
                        <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tolerancePourcent" class="field-label">Tolérance (%)</label>
                    <input id="tolerancePourcent" type="number" min="0" max="100" step="1" wire:model="tolerancePourcent" required
                           class="field-input mt-1">
                    @error('tolerancePourcent')
                        <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="debut" class="field-label">Date de début</label>
                    <input id="debut" type="date" wire:model.live="debut" required class="field-input mt-1">
                    @error('debut')
                        <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="fin" class="field-label">Date de fin</label>
                    <input id="fin" type="date" wire:model="fin" readonly
                           title="Calculée automatiquement selon le type et la date de début"
                           class="field-input mt-1 readonly:bg-[var(--surface-soft)] readonly:text-[var(--text-muted)]">
                    <p class="mt-1 text-xs text-[var(--text-muted)]">Calculée automatiquement selon le type et la date de début.</p>
                    @error('fin')
                        <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Créer une période</button>
        </form>
    @endif

    @if ($periodes->isEmpty())
        <div class="card empty-state">Aucune période n’est enregistrée pour ce Jardin.</div>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Période</th>
                        <th scope="col">Dates</th>
                        <th scope="col" class="num">Tolérance</th>
                        <th scope="col" class="text-right"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($periodes as $periode)
                        <tr wire:key="periode-{{ $periode->id }}">
                            <td class="font-medium">{{ ucfirst($periode->type) }}</td>
                            <td>{{ $periode->debut->format('d/m/Y') }} – {{ $periode->fin->format('d/m/Y') }}</td>
                            <td class="num">{{ str_replace('.', ',', $periode->tolerance_pourcent) }} %</td>
                            <td class="text-right">
                                <a href="{{ route('paniers.periodes.show', $periode) }}" class="action-link">Ouvrir</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
