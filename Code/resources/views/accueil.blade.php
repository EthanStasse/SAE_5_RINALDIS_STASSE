<x-layouts.app titre="Accueil">
    <h1 class="page-title">Bonjour {{ auth()->user()->name }}</h1>

    @if ($structureCourante)
        <p class="mt-2 text-[var(--text-muted)]">Vous travaillez dans le Jardin <strong>{{ $structureCourante->nom_commercial }}</strong>.</p>
    @endif

    @if ($nombreAlertes > 0)
        <a href="{{ route('alertes.index') }}" class="mt-6 block rounded-xl border-2 border-red-500 bg-[var(--danger-soft)] p-4 font-medium text-[var(--danger-text)] hover:border-red-600">
            {{ $nombreAlertes }} alerte(s) en cours dans les serres — voir le détail
        </a>
    @endif
</x-layouts.app>
