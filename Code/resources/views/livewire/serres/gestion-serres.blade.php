<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">Serres</h1>

        @if ($peutGerer && ! $formulaireOuvert)
            <button type="button" wire:click="creer" class="btn btn-primary">
                Déclarer une serre
            </button>
        @endif
    </div>

    @if ($confirmation)
        <p class="alert alert-success" role="status">{{ $confirmation }}</p>
    @endif

    @error('suppression')
        <p class="alert alert-danger" role="alert">{{ $message }}</p>
    @enderror

    @if ($formulaireOuvert)
        <form wire:submit="enregistrer" class="card space-y-4 p-5">
            <h2 class="section-title">{{ $serreEnCours ? 'Modifier la serre' : 'Nouvelle serre' }}</h2>

            <div>
                <label for="nom" class="field-label">Nom</label>
                <input id="nom" type="text" wire:model="nom" maxlength="100" required
                       class="field-input mt-1 max-w-md">
                @error('nom')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="emplacement" class="field-label">Emplacement <span class="font-normal text-[var(--text-muted)]">(facultatif)</span></label>
                <input id="emplacement" type="text" wire:model="emplacement" maxlength="255" placeholder="Ex. : parcelle 2, près du hangar"
                       class="field-input mt-1 max-w-md">
                @error('emplacement')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <button type="button" wire:click="annuler" class="btn btn-secondary">Annuler</button>
            </div>
        </form>
    @endif

    @if ($serres->isEmpty())
        <div class="card empty-state">Aucune serre n'est déclarée pour ce Jardin.</div>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Emplacement</th>
                        <th scope="col" class="num">Boîtiers</th>
                        @if ($peutGerer || $peutReglerSeuils)
                            <th scope="col" class="text-right"><span class="sr-only">Actions</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($serres as $serre)
                        <tr wire:key="serre-{{ $serre->id }}">
                            <td class="font-medium">
                                <a href="{{ route('serres.show', $serre) }}" class="link-content">{{ $serre->nom }}</a>
                                @if ($serre->alertes_ouvertes_count > 0)
                                    <span class="badge badge-danger ml-2" aria-label="{{ $serre->alertes_ouvertes_count }} alerte(s)">{{ $serre->alertes_ouvertes_count }} alerte(s)</span>
                                @endif
                            </td>
                            <td class="text-[var(--text-muted)]">{{ $serre->emplacement ?? '—' }}</td>
                            <td class="num">{{ $serre->boitiers_count }}</td>
                            @if ($peutGerer || $peutReglerSeuils)
                                <td class="whitespace-nowrap text-right">
                                    @if ($peutReglerSeuils)
                                        <a href="{{ route('serres.seuils', $serre) }}" class="action-link">Seuils</a>
                                    @endif
                                    @if ($peutGerer)
                                        <a href="{{ route('serres.boitiers', $serre) }}" class="action-link">Boîtiers</a>
                                        <button type="button" wire:click="modifier({{ $serre->id }})" class="action-link">Modifier</button>
                                        <button type="button" wire:click="supprimer({{ $serre->id }})"
                                                wire:confirm="Supprimer la serre « {{ $serre->nom }} » ?"
                                                class="action-link action-link-danger">Supprimer</button>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
