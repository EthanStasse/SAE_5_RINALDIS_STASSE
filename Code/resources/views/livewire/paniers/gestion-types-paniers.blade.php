<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">Types de paniers</h1>

        @if ($peutGerer && ! $formulaireOuvert)
            <button type="button" wire:click="creer" class="btn btn-primary">
                Ajouter un type de panier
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
            <h2 class="section-title">{{ $typeEnCours ? 'Modifier le type de panier' : 'Nouveau type de panier' }}</h2>

            <div>
                <label for="nom" class="field-label">Nom</label>
                <input id="nom" type="text" wire:model="nom" maxlength="100" required class="field-input mt-1 max-w-md">
                @error('nom')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="prixCible" class="field-label">Prix cible (€)</label>
                <input id="prixCible" type="text" inputmode="decimal" wire:model="prixCible" required placeholder="13,80"
                       class="field-input mt-1 max-w-md">
                @error('prixCible')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <button type="button" wire:click="annuler" class="btn btn-secondary">Annuler</button>
            </div>
        </form>
    @endif

    @if ($types->isEmpty())
        <div class="card empty-state">Aucun type de panier n’est enregistré pour ce Jardin.</div>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col" class="num">Prix cible</th>
                        @if ($peutGerer)
                            <th scope="col" class="text-right"><span class="sr-only">Actions</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($types as $type)
                        <tr wire:key="type-panier-{{ $type->id }}">
                            <td class="font-medium">{{ $type->nom }}</td>
                            <td class="num">{{ str_replace('.', ',', $type->prix_cible) }} €</td>
                            @if ($peutGerer)
                                <td class="whitespace-nowrap text-right">
                                    <button type="button" wire:click="modifier({{ $type->id }})" class="action-link">Modifier</button>
                                    <button type="button" wire:click="supprimer({{ $type->id }})"
                                            wire:confirm="Supprimer le type de panier « {{ $type->nom }} » ?"
                                            class="action-link action-link-danger">Supprimer</button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
