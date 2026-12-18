<x-layouts.app titre="Connexion">
    <div class="card mx-auto mt-12 max-w-sm p-6">
        <h1 class="section-title">Connexion</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Logiciel de gestion des Jardins de Cocagne</p>

        @if (session('status'))
            <p class="alert alert-success mt-4">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="field-input mt-1">
                @error('email')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="field-label">Mot de passe</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="field-input mt-1">
                @error('password')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- EF-D-10 : pas de case « Rester connecté » : une session ne dure jamais plus de 12 h. --}}

            <button type="submit" class="btn btn-primary w-full">
                Se connecter
            </button>
        </form>

        {{-- EF-D-04 : lien vers la demande de réinitialisation. --}}
        <p class="mt-4 text-center text-sm">
            <a href="{{ route('password.request') }}" class="link-content">Mot de passe oublié ?</a>
        </p>
    </div>
</x-layouts.app>
