{{-- Mot de passe redemandé avant une action sensible (ex. activer la double authentification). --}}
<x-layouts.app titre="Confirmez votre mot de passe">
    <div class="card mx-auto mt-12 max-w-sm p-6">
        <h1 class="section-title">Confirmez votre mot de passe</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Pour votre sécurité, saisissez de nouveau votre mot de passe avant de continuer.</p>

        <form method="POST" action="{{ url('/user/confirm-password') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="password" class="field-label">Mot de passe</label>
                <input id="password" name="password" type="password" required autofocus autocomplete="current-password"
                       class="field-input mt-1">
                @error('password')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary w-full">
                Confirmer
            </button>
        </form>
    </div>
</x-layouts.app>
