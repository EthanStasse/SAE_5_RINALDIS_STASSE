<x-layouts.app titre="Historique des compositions">
    <div class="space-y-6">
        <h1 class="page-title">Historique des compositions</h1>

        @php
            $compositions = \App\Models\Composition::with(['periode', 'validePar'])
                ->whereNotNull('valide_le')
                ->orderByDesc('valide_le')
                ->get();
        @endphp

        @if ($compositions->isEmpty())
            <div class="card empty-state">Aucune composition validée.</div>
        @else
            <div class="card overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Période</th>
                            <th scope="col">Validée le</th>
                            <th scope="col">Validée par</th>
                            <th scope="col" class="text-right"><span class="sr-only">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($compositions as $composition)
                            <tr>
                                <th scope="row" class="font-medium">{{ ucfirst($composition->periode->type) }} du {{ $composition->periode->debut->format('d/m/Y') }} au {{ $composition->periode->fin->format('d/m/Y') }}</th>
                                <td class="whitespace-nowrap">{{ $composition->valide_le->timezone('Europe/Paris')->format('d/m/Y à H:i') }}</td>
                                <td>{{ $composition->validePar?->name }}</td>
                                <td class="text-right">
                                    <a href="{{ route('paniers.periodes.show', $composition->periode) }}" class="action-link">Voir</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>
