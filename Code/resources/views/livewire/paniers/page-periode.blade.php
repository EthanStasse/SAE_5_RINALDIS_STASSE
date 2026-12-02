<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">Panier · {{ ucfirst($periode->type) }} du {{ $periode->debut->format('d/m/Y') }} au {{ $periode->fin->format('d/m/Y') }}</h1>
        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">Tolérance : {{ str_replace('.', ',', $periode->tolerance_pourcent) }} %</p>
    </div>

    @if ($confirmation)
        <p class="rounded-md bg-green-50 dark:bg-green-950 px-4 py-2 text-sm text-green-800 dark:text-green-400" role="status">{{ $confirmation }}</p>
    @endif

    @if ($estValidee)
        <p class="rounded-md bg-green-50 dark:bg-green-950 px-4 py-3 text-sm text-green-800 dark:text-green-400" role="status">
            Composition validée
        </p>
    @endif

    <form wire:submit="enregistrerDonnees" class="space-y-6">
        <section class="space-y-3">
            <h2 class="text-lg font-semibold">Stock disponible</h2>
            @if ($legumes->isEmpty())
                <p class="text-sm text-stone-600 dark:text-stone-400">Aucun légume n’est enregistré pour ce Jardin.</p>
            @else
                <div class="overflow-x-auto rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-stone-200 dark:border-stone-700 bg-stone-50 dark:bg-stone-950 text-stone-600 dark:text-stone-400">
                            <tr>
                                <th scope="col" class="px-4 py-2 font-medium">Légume</th>
                                <th scope="col" class="px-4 py-2 font-medium">Prix unitaire</th>
                                <th scope="col" class="px-4 py-2 font-medium">Plus petite quantité par panier</th>
                                <th scope="col" class="px-4 py-2 font-medium">Stock disponible</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 dark:divide-stone-800">
                            @foreach ($legumes as $legume)
                                <tr wire:key="stock-{{ $legume->id }}">
                                    <th scope="row" class="px-4 py-2 font-medium">{{ $legume->nom }}</th>
                                    <td class="px-4 py-2">{{ str_replace('.', ',', $legume->prix_unitaire) }} €</td>
                                    <td class="px-4 py-2">{{ str_replace('.', ',', $legume->pas) }} {{ $legume->unite }}</td>
                                    <td class="px-4 py-2">
                                        @if ($peutGerer && ! $estValidee)
                                            <label class="sr-only" for="stock-{{ $legume->id }}">Stock de {{ $legume->nom }}</label>
                                            <input id="stock-{{ $legume->id }}" type="text" inputmode="decimal" wire:model="quantitesStock.{{ $legume->id }}" aria-describedby="erreur-stock-{{ $legume->id }}"
                                                   class="w-32 rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-1.5 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                                            <span class="ml-1">{{ $legume->unite }}</span>
                                            @error('quantitesStock.'.$legume->id)
                                                <span id="erreur-stock-{{ $legume->id }}" class="mt-1 block text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</span>
                                            @enderror
                                        @else
                                            {{ str_replace('.', ',', $stocksEnregistres->get($legume->id)?->quantite ?? '0.000') }} {{ $legume->unite }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-semibold">Besoins en paniers</h2>
            @if ($types->isEmpty())
                <p class="text-sm text-stone-600 dark:text-stone-400">Aucun type de panier n’est enregistré pour ce Jardin.</p>
            @else
                <div class="overflow-x-auto rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-stone-200 dark:border-stone-700 bg-stone-50 dark:bg-stone-950 text-stone-600 dark:text-stone-400">
                            <tr>
                                <th scope="col" class="px-4 py-2 font-medium">Type de panier</th>
                                <th scope="col" class="px-4 py-2 font-medium">Prix cible</th>
                                <th scope="col" class="px-4 py-2 font-medium">Nombre de paniers</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 dark:divide-stone-800">
                            @foreach ($types as $type)
                                <tr wire:key="besoin-{{ $type->id }}">
                                    <th scope="row" class="px-4 py-2 font-medium">{{ $type->nom }}</th>
                                    <td class="px-4 py-2">{{ str_replace('.', ',', $type->prix_cible) }} €</td>
                                    <td class="px-4 py-2">
                                        @if ($peutGerer && ! $estValidee)
                                            <label class="sr-only" for="besoin-{{ $type->id }}">Nombre de {{ $type->nom }}</label>
                                            <input id="besoin-{{ $type->id }}" type="number" min="0" step="1" wire:model="nombrePaniers.{{ $type->id }}" aria-describedby="erreur-besoin-{{ $type->id }}"
                                                   class="w-32 rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-1.5 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                                            @error('nombrePaniers.'.$type->id)
                                                <span id="erreur-besoin-{{ $type->id }}" class="mt-1 block text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</span>
                                            @enderror
                                        @else
                                            {{ $besoinsEnregistres->get($type->id)?->nombre_paniers ?? 0 }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($peutGerer && ! $estValidee)
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-md bg-green-800 px-4 py-2 text-sm font-medium text-white hover:bg-green-900">
                    Enregistrer le stock et les besoins
                </button>
                <button type="button" wire:click="calculer" class="rounded-md border border-green-800 dark:border-green-500 px-4 py-2 text-sm font-medium text-green-900 dark:text-green-300 hover:bg-green-50 dark:hover:bg-green-950">
                    Calculer
                </button>
                <button type="button" wire:click="valider" class="rounded-md border border-green-800 dark:border-green-500 px-4 py-2 text-sm font-medium text-green-900 dark:text-green-300 hover:bg-green-50 dark:hover:bg-green-950">
                    Valider
                </button>
            </div>
        @endif
    </form>

    @if ($resultat)
        <section class="space-y-4" aria-live="polite">
            <h2 class="text-lg font-semibold">Résultat du calcul</h2>

            @if (! $resultat['reussi'])
                <p class="rounded-md bg-red-50 dark:bg-red-950 px-4 py-3 text-sm text-red-800 dark:text-red-300" role="alert">
                    {{ $resultat['messageEchec'] }}
                </p>
            @else
                @forelse ($resultat['types'] as $typeResultat)
                    <div class="overflow-x-auto rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900">
                        <div class="border-b border-stone-200 dark:border-stone-700 px-4 py-3">
                            <h3 class="font-semibold">{{ $typeResultat['nom'] }}</h3>
                            <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                                Valeur : {{ $typeResultat['valeur'] }} · Cible : {{ $typeResultat['prixCible'] }} · Écart : {{ $typeResultat['ecart'] }} par panier
                            </p>
                        </div>
                        <table class="w-full text-left text-sm">
                            <thead class="bg-stone-50 dark:bg-stone-950 text-stone-600 dark:text-stone-400">
                                <tr>
                                    <th scope="col" class="px-4 py-2 font-medium">Légume</th>
                                    <th scope="col" class="px-4 py-2 font-medium">Quantité par panier</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 dark:divide-stone-800">
                                @foreach ($typeResultat['legumes'] as $legumeResultat)
                                    <tr>
                                        <th scope="row" class="px-4 py-2 font-medium">{{ $legumeResultat['nom'] }}</th>
                                        <td class="px-4 py-2">{{ $legumeResultat['quantite'] }} {{ $legumeResultat['unite'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @empty
                    <p class="text-sm text-stone-600 dark:text-stone-400">Aucun besoin en panier n’est enregistré pour cette période.</p>
                @endforelse

                <div class="space-y-2 rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900 p-4">
                    <h3 class="font-semibold">Reste du stock</h3>
                    <ul class="space-y-1 text-sm">
                        @foreach ($resultat['reste'] as $reste)
                            <li>{{ $reste['nom'] }} : {{ $reste['quantite'] }} {{ $reste['unite'] }}</li>
                        @endforeach
                    </ul>
                    <p class="text-sm font-medium">Valeur restante : {{ $resultat['valeurReste'] }}</p>
                </div>
            @endif
        </section>
    @endif
</div>
