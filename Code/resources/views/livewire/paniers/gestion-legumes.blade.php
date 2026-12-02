<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Légumes</h1>

        @if ($peutGerer && ! $formulaireOuvert)
            <button type="button" wire:click="creer"
                    class="rounded-md bg-green-800 px-4 py-2 text-sm font-medium text-white hover:bg-green-900">
                Ajouter un légume
            </button>
        @endif
    </div>

    @if ($confirmation)
        <p class="rounded-md bg-green-50 dark:bg-green-950 px-4 py-2 text-sm text-green-800 dark:text-green-400" role="status">{{ $confirmation }}</p>
    @endif

    @error('suppression')
        <p class="rounded-md bg-red-50 dark:bg-red-950 px-4 py-2 text-sm text-red-800 dark:text-red-300" role="alert">{{ $message }}</p>
    @enderror

    @if ($formulaireOuvert)
        <form wire:submit="enregistrer" class="space-y-4 rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900 p-5 shadow-sm">
            <h2 class="text-lg font-semibold">{{ $legumeEnCours ? 'Modifier le légume' : 'Nouveau légume' }}</h2>

            <div>
                <label for="nom" class="block text-sm font-medium">Nom</label>
                <input id="nom" type="text" wire:model="nom" maxlength="100" required
                       class="mt-1 w-full max-w-md rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-2 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                @error('nom')
                    <p class="mt-1 text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="unite" class="block text-sm font-medium">Unité</label>
                <input id="unite" type="text" wire:model="unite" maxlength="20" required placeholder="kg, botte, pièce…"
                       class="mt-1 w-full max-w-md rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-2 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                @error('unite')
                    <p class="mt-1 text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="prixUnitaire" class="block text-sm font-medium">Prix unitaire (€)</label>
                <input id="prixUnitaire" type="text" inputmode="decimal" wire:model="prixUnitaire" required placeholder="1,80"
                       class="mt-1 w-full max-w-md rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-2 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                @error('prixUnitaire')
                    <p class="mt-1 text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="pas" class="block text-sm font-medium">Pas de distribution ({{ $unite }})</label>
                <input id="pas" type="text" inputmode="decimal" wire:model="pas" required placeholder="0,100"
                       class="mt-1 w-full max-w-md rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-2 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                @error('pas')
                    <p class="mt-1 text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-md bg-green-800 px-4 py-2 text-sm font-medium text-white hover:bg-green-900">
                    Enregistrer
                </button>
                <button type="button" wire:click="annuler" class="rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-4 py-2 text-sm hover:bg-stone-100 dark:hover:bg-stone-800">
                    Annuler
                </button>
            </div>
        </form>
    @endif

    @if ($legumes->isEmpty())
        <p class="text-stone-600 dark:text-stone-400">Aucun légume n’est enregistré pour ce Jardin.</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 dark:border-stone-700 bg-stone-50 dark:bg-stone-950 text-stone-600 dark:text-stone-400">
                    <tr>
                        <th scope="col" class="px-4 py-2 font-medium">Nom</th>
                        <th scope="col" class="px-4 py-2 font-medium">Unité</th>
                        <th scope="col" class="px-4 py-2 font-medium">Prix unitaire</th>
                        <th scope="col" class="px-4 py-2 font-medium">Pas</th>
                        @if ($peutGerer)
                            <th scope="col" class="px-4 py-2 font-medium"><span class="sr-only">Actions</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 dark:divide-stone-800">
                    @foreach ($legumes as $legume)
                        <tr wire:key="legume-{{ $legume->id }}">
                            <td class="px-4 py-2 font-medium">{{ $legume->nom }}</td>
                            <td class="px-4 py-2">{{ $legume->unite }}</td>
                            <td class="px-4 py-2">{{ str_replace('.', ',', $legume->prix_unitaire) }} €</td>
                            <td class="px-4 py-2">{{ str_replace('.', ',', $legume->pas) }} {{ $legume->unite }}</td>
                            @if ($peutGerer)
                                <td class="space-x-3 px-4 py-2 text-right whitespace-nowrap">
                                    <button type="button" wire:click="modifier({{ $legume->id }})" class="text-green-800 dark:text-green-400 underline hover:text-green-950 dark:hover:text-green-300">Modifier</button>
                                    <button type="button" wire:click="supprimer({{ $legume->id }})"
                                            wire:confirm="Supprimer le légume « {{ $legume->nom }} » ?"
                                            class="text-red-700 dark:text-red-400 underline hover:text-red-900 dark:hover:text-red-200">Supprimer</button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
