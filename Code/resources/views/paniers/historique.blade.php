<x-layouts.app titre="Historique des compositions">
    <div class="space-y-6">
        <h1 class="text-2xl font-semibold">Historique des compositions</h1>

        @php
            $compositions = \App\Models\Composition::with(['periode', 'validePar'])
                ->whereNotNull('valide_le')
                ->orderByDesc('valide_le')
                ->get();
        @endphp

        @if ($compositions->isEmpty())
            <p class="text-stone-600 dark:text-stone-400">Aucune composition validée.</p>
        @else
            <div class="overflow-x-auto rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 dark:border-stone-700 bg-stone-50 dark:bg-stone-950 text-stone-600 dark:text-stone-400">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-medium">Période</th>
                            <th scope="col" class="px-4 py-2 font-medium">Validée le</th>
                            <th scope="col" class="px-4 py-2 font-medium">Validée par</th>
                            <th scope="col" class="px-4 py-2 font-medium"><span class="sr-only">Action</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 dark:divide-stone-800">
                        @foreach ($compositions as $composition)
                            <tr>
                                <th scope="row" class="px-4 py-2 font-medium">{{ ucfirst($composition->periode->type) }} du {{ $composition->periode->debut->format('d/m/Y') }} au {{ $composition->periode->fin->format('d/m/Y') }}</th>
                                <td class="px-4 py-2">{{ $composition->valide_le->timezone('Europe/Paris')->format('d/m/Y à H:i') }}</td>
                                <td class="px-4 py-2">{{ $composition->validePar?->name }}</td>
                                <td class="px-4 py-2 text-right">
                                    <a href="{{ route('paniers.periodes.show', $composition->periode) }}" class="text-green-800 dark:text-green-400 underline hover:text-green-950 dark:hover:text-green-300">
                                        Voir
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>
