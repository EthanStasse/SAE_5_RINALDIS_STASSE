<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Périodes de paniers</h1>
    </div>

    @if ($peutGerer)
        <nav class="flex flex-wrap gap-3" aria-label="Gestion des paniers">
            <a href="{{ route('paniers.legumes') }}" class="rounded-md border border-green-800 dark:border-green-500 px-4 py-2 text-sm font-medium text-green-900 dark:text-green-300 hover:bg-green-50 dark:hover:bg-green-950">
                Gérer les légumes
            </a>
            <a href="{{ route('paniers.types') }}" class="rounded-md border border-green-800 dark:border-green-500 px-4 py-2 text-sm font-medium text-green-900 dark:text-green-300 hover:bg-green-50 dark:hover:bg-green-950">
                Gérer les types de paniers
            </a>
        </nav>
    @endif

    @can('voir-paniers')
        <a href="{{ route('paniers.historique') }}" class="text-sm text-green-800 dark:text-green-400 underline hover:text-green-950 dark:hover:text-green-300">
            Voir l’historique des compositions
        </a>
    @endcan

    @if ($confirmation)
        <p class="rounded-md bg-green-50 dark:bg-green-950 px-4 py-2 text-sm text-green-800 dark:text-green-400" role="status">{{ $confirmation }}</p>
    @endif

    @if ($peutGerer)
        <form wire:submit="creer" class="space-y-4 rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900 p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Créer une période</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="type" class="block text-sm font-medium">Type de période</label>
                    <select id="type" wire:model="type" required
                            class="mt-1 w-full rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-2 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                        <option value="semaine">Semaine</option>
                        <option value="mois">Mois</option>
                    </select>
                    @error('type')
                        <p class="mt-1 text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tolerancePourcent" class="block text-sm font-medium">Tolérance (%)</label>
                    <input id="tolerancePourcent" type="number" min="0" max="100" step="1" wire:model="tolerancePourcent" required
                           class="mt-1 w-full rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-2 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                    @error('tolerancePourcent')
                        <p class="mt-1 text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="debut" class="block text-sm font-medium">Date de début</label>
                    <input id="debut" type="date" wire:model="debut" required
                           class="mt-1 w-full rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-2 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                    @error('debut')
                        <p class="mt-1 text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="fin" class="block text-sm font-medium">Date de fin</label>
                    <input id="fin" type="date" wire:model="fin" required
                           class="mt-1 w-full rounded-md border border-stone-300 dark:border-stone-600 dark:bg-stone-800 px-3 py-2 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                    @error('fin')
                        <p class="mt-1 text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button type="submit" class="rounded-md bg-green-800 px-4 py-2 text-sm font-medium text-white hover:bg-green-900">
                Créer une période
            </button>
        </form>
    @endif

    @if ($periodes->isEmpty())
        <p class="text-stone-600 dark:text-stone-400">Aucune période n’est enregistrée pour ce Jardin.</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 dark:border-stone-700 bg-stone-50 dark:bg-stone-950 text-stone-600 dark:text-stone-400">
                    <tr>
                        <th scope="col" class="px-4 py-2 font-medium">Période</th>
                        <th scope="col" class="px-4 py-2 font-medium">Dates</th>
                        <th scope="col" class="px-4 py-2 font-medium">Tolérance</th>
                        <th scope="col" class="px-4 py-2 font-medium"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 dark:divide-stone-800">
                    @foreach ($periodes as $periode)
                        <tr wire:key="periode-{{ $periode->id }}">
                            <td class="px-4 py-2 font-medium">{{ ucfirst($periode->type) }}</td>
                            <td class="px-4 py-2">{{ $periode->debut->format('d/m/Y') }} – {{ $periode->fin->format('d/m/Y') }}</td>
                            <td class="px-4 py-2">{{ str_replace('.', ',', $periode->tolerance_pourcent) }} %</td>
                            <td class="px-4 py-2 text-right">
                                <a href="{{ route('paniers.periodes.show', $periode) }}" class="text-green-800 dark:text-green-400 underline hover:text-green-950 dark:hover:text-green-300">
                                    Ouvrir
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
