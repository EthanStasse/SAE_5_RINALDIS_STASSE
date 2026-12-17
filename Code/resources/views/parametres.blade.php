{{-- Préférences personnelles : thème clair ou sombre (mémorisé dans le
     navigateur par public/js/theme.js) et déconnexion. --}}
<x-layouts.app titre="Paramètres">
    <div class="mx-auto max-w-xl space-y-6">
        <h1 class="text-2xl font-semibold">Paramètres</h1>

        <section class="rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900 p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Thème :</h2>

            {{-- Bouton : bascule entre le thème clair et le thème sombre. --}}
            <button type="button" data-bascule-theme aria-pressed="false" title="Changer de thème"
                    class="mt-2 rounded-md border border-stone-300 dark:border-stone-600 px-3 py-1.5 text-sm hover:bg-stone-100 dark:hover:bg-stone-800 focus:outline-none focus:ring-2 focus:ring-green-700">
                <span class="sr-only" data-libelle-theme>Activer le mode sombre</span>
                <span class="dark:hidden">Clair</span>
                <span class="hidden dark:inline">Sombre</span>
            </button>
        </section>

        @can('gerer-comptes')
            <section class="rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900 p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Administration</h2>
                <p class="mt-4 text-sm">
                    <a href="{{ route('comptes.create') }}" class="text-green-800 dark:text-green-400 underline">Créer un compte</a>
                </p>
            </section>
        @endcan

        <section class="rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900 p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Session</h2>
            <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                Vous déconnecter de votre session actuelle sur cet appareil.
            </p>

            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="rounded-md border border-red-600 px-4 py-2 text-sm font-medium text-red-700 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950 focus:outline-none focus:ring-2 focus:ring-red-600">
                    Se déconnecter
                </button>
            </form>
        </section>
    </div>
</x-layouts.app>
