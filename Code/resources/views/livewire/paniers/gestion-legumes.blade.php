<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">Légumes</h1>

        @if ($peutGerer && ! $formulaireOuvert)
            <button type="button" wire:click="creer" class="btn btn-primary">
                Ajouter un légume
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
            <h2 class="section-title">{{ $legumeEnCours ? 'Modifier le légume' : 'Nouveau légume' }}</h2>

            <div>
                <label for="nom" class="field-label">Nom</label>
                <input id="nom" type="text" wire:model="nom" maxlength="100" required class="field-input mt-1 max-w-md">
                @error('nom')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="unite" class="field-label">Unité</label>
                <input id="unite" type="text" wire:model="unite" maxlength="20" required placeholder="kg, botte, pièce…"
                       class="field-input mt-1 max-w-md">
                @error('unite')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="prixUnitaire" class="field-label">Prix unitaire (€)</label>
                <input id="prixUnitaire" type="text" inputmode="decimal" wire:model="prixUnitaire" required placeholder="1,80"
                       class="field-input mt-1 max-w-md">
                @error('prixUnitaire')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="pas" class="field-label">Pas de distribution ({{ $unite }})</label>
                <input id="pas" type="text" inputmode="decimal" wire:model="pas" required placeholder="0,100"
                       class="field-input mt-1 max-w-md">
                @error('pas')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <button type="button" wire:click="annuler" class="btn btn-secondary">Annuler</button>
            </div>
        </form>
    @endif

    @if ($legumes->isEmpty())
        <div class="card empty-state">Aucun légume n’est enregistré pour ce Jardin.</div>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Unité</th>
                        <th scope="col" class="num">Prix unitaire</th>
                        <th scope="col" class="num">Pas</th>
                        @if ($peutGerer)
                            <th scope="col" class="text-right"><span class="sr-only">Actions</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($legumes as $legume)
                        <tr wire:key="legume-{{ $legume->id }}">
                            <td class="font-medium">{{ $legume->nom }}</td>
                            <td>{{ $legume->unite }}</td>
                            <td class="num">{{ str_replace('.', ',', $legume->prix_unitaire) }} €</td>
                            <td class="num">{{ str_replace('.', ',', $legume->pas) }} {{ $legume->unite }}</td>
                            @if ($peutGerer)
                                <td class="whitespace-nowrap text-right">
                                    <button type="button" wire:click="modifier({{ $legume->id }})" class="action-link">Modifier</button>
                                    <button type="button" wire:click="supprimer({{ $legume->id }})"
                                            wire:confirm="Supprimer le légume « {{ $legume->nom }} » ?"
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
