{{-- EF-D-08 : deuxième étape de la connexion des administrateurs.
     Le code de secours est dans un <details> : pas de JavaScript nécessaire. --}}
<x-layouts.app titre="Double authentification">
    <div class="card mx-auto mt-12 max-w-sm p-6">
        <h1 class="section-title">Double authentification</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">
            Ouvrez l'application d'authentification de votre téléphone et saisissez le code à 6 chiffres.
        </p>

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="code" class="field-label">Code de vérification</label>
                <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" required autofocus autocomplete="one-time-code"
                       class="field-input mt-1 text-center text-lg tracking-widest">
                @error('code')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary w-full">
                Valider
            </button>
        </form>

        <details class="mt-6 text-sm" @error('recovery_code') open @enderror>
            <summary class="cursor-pointer link-content">Utiliser un code de secours</summary>
            <p class="mt-2 text-[var(--text-muted)]">Téléphone perdu ? Saisissez l'un des codes de secours notés lors de l'activation. Chaque code ne sert qu'une fois.</p>

            <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-3 space-y-3">
                @csrf
                <label for="recovery_code" class="block font-medium">Code de secours</label>
                <input id="recovery_code" name="recovery_code" type="text" required autocomplete="off"
                       class="field-input">
                @error('recovery_code')
                    <p class="text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
                <button type="submit" class="btn btn-secondary w-full">
                    Valider le code de secours
                </button>
            </form>
        </details>

        <p class="mt-6 text-center text-sm">
            <a href="{{ route('login') }}" class="text-[var(--text-muted)] hover:underline">Revenir à la connexion</a>
        </p>
    </div>
</x-layouts.app>
