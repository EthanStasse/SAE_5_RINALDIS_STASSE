{{-- Préférences personnelles : thème clair ou sombre (mémorisé dans le
     navigateur par public/js/theme.js) et déconnexion. --}}
<x-layouts.app titre="Paramètres">
    <div class="mx-auto max-w-xl space-y-6">
        <h1 class="page-title">Paramètres</h1>

        <section class="card p-6">
            <h2 class="section-title">Thème :</h2>

            {{-- Bouton : bascule entre le thème clair et le thème sombre. --}}
            <button type="button" data-bascule-theme aria-pressed="false" title="Changer de thème"
                    class="btn btn-secondary mt-2">
                <span class="sr-only" data-libelle-theme>Activer le mode sombre</span>
                <span class="dark:hidden">Clair</span>
                <span class="hidden dark:inline">Sombre</span>
            </button>
        </section>

        @can('gerer-comptes')
            <section class="card p-6">
                <h2 class="section-title">Administration</h2>
                <p class="mt-4 text-sm">
                    <a href="{{ route('comptes.create') }}" class="link-content">Créer un compte</a>
                </p>
            </section>
        @endcan

        <section class="card p-6">
            <h2 class="section-title">Session</h2>
            <p class="mt-1 text-sm text-[var(--text-muted)]">
                Vous déconnecter de votre session actuelle sur cet appareil.
            </p>

            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="btn btn-danger">
                    Se déconnecter
                </button>
            </form>
        </section>
    </div>
</x-layouts.app>
