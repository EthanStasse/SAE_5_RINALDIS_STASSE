{{-- EF-D-04 : demande du lien de réinitialisation.
     EF-D-07 : le même message s'affiche que l'adresse ait un compte ou non. --}}
<x-layouts.app titre="Mot de passe oublié">
    <div class="card mx-auto mt-12 max-w-sm p-6">
        <h1 class="section-title">Mot de passe oublié</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">
            Indiquez votre adresse e-mail : vous recevrez un lien pour choisir un nouveau mot de passe.
        </p>

        @if (session('status'))
            <p class="alert alert-success mt-4" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="field-input mt-1">
                @error('email')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary w-full">
                Recevoir le lien
            </button>
        </form>

        <p class="mt-4 text-center text-sm">
            <a href="{{ route('login') }}" class="link-content">Revenir à la connexion</a>
        </p>
    </div>
</x-layouts.app>
