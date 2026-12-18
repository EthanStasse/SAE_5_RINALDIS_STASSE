{{-- EF-D-06 : page affichée quand la limite par adresse IP est atteinte (429).
     Le message parle du réseau, jamais d'un compte : il ne révèle rien (EF-D-07). --}}
<x-layouts.app titre="Trop de tentatives">
    <div class="card mx-auto mt-12 max-w-sm p-6">
        <h1 class="section-title">Trop de tentatives</h1>

        <p class="mt-2 text-sm text-[var(--text-muted)]">
            Trop de tentatives de connexion depuis ce réseau. Pour votre sécurité,
            patientez {{ $exception->getHeaders()['Retry-After'] ?? 60 }} secondes avant de réessayer.
        </p>

        <a href="{{ route('login') }}" class="link-content mt-4 inline-block text-sm">
            Revenir à la connexion
        </a>
    </div>
</x-layouts.app>
