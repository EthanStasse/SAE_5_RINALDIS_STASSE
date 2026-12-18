@props(['titre' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titre ? $titre.' · ' : '' }}{{ config('app.name') }}</title>
    {{-- Chargé avant le CSS et sans « defer » : le thème est appliqué avant
         l'affichage, sans flash blanc. Fichier externe : autorisé par la CSP. --}}
    <script src="{{ asset('js/theme.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
    @auth
        <header class="sticky top-0 z-30 border-b bg-[var(--surface)] border-[var(--border)] shadow-sm">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-x-6 gap-y-2 px-4 py-2.5 max-sm:flex-col max-sm:items-stretch">
                <div class="flex min-w-0 items-center gap-4 overflow-x-auto max-sm:flex-col max-sm:items-start">
                    <a href="{{ route('accueil') }}" class="shrink-0 font-semibold text-[var(--accent)]">{{ config('app.name') }}</a>

                    <nav class="flex items-center gap-1" aria-label="Menu principal">
                        @can('voir-serres')
                            <a href="{{ route('serres.index') }}" class="nav-link" @if(request()->routeIs('serres.*')) aria-current="page" @endif>Serres</a>
                            <a href="{{ route('alertes.index') }}" class="nav-link" @if(request()->routeIs('alertes.*')) aria-current="page" @endif>
                                Alertes
                                @if ($nombreAlertes > 0)
                                    <span class="badge badge-danger" aria-label="{{ $nombreAlertes }} alerte(s) en cours">{{ $nombreAlertes }}</span>
                                @endif
                            </a>
                        @endcan

                        @can('voir-paniers')
                            <a href="{{ route('paniers.periodes') }}" class="nav-link" @if(request()->routeIs('paniers.*')) aria-current="page" @endif>Panier</a>
                        @endcan

                        @can('voir-audit')
                            <a href="{{ route('journal-connexions') }}" class="nav-link" @if(request()->routeIs('journal-connexions')) aria-current="page" @endif>Journal des connexions</a>
                        @endcan

                        <a href="{{ route('parametres') }}" class="nav-link" @if(request()->routeIs('parametres')) aria-current="page" @endif>Paramètres</a>
                    </nav>
                </div>

                <div class="flex shrink-0 items-center justify-end gap-3 text-sm max-sm:justify-start">
                    @if ($structureCourante)
                        <span class="badge badge-neutral" title="Jardin courant">{{ $structureCourante->nom_commercial }}</span>
                    @endif
                    {{-- EF-D-14 : accès à Mon compte depuis toutes les pages. --}}
                    <a href="{{ route('mon-compte') }}" class="nav-link" title="Mon compte">
                        {{ auth()->user()->name }} · Mon compte
                    </a>
                </div>
            </div>
        </header>
    @endauth

    <main class="mx-auto max-w-6xl px-4 py-8">
        {{ $slot }}
    </main>
</body>
</html>
