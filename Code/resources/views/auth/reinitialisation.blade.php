{{-- EF-D-04 : choix du nouveau mot de passe depuis le lien reçu par e-mail.
     Le jeton voyage dans un champ caché ; la politique EF-D-05 est rappelée. --}}
<x-layouts.app titre="Nouveau mot de passe">
    <div class="card mx-auto mt-12 max-w-sm p-6">
        <h1 class="section-title">Nouveau mot de passe</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">
            Au moins 12 caractères, avec une majuscule, une minuscule, un chiffre et un caractère spécial.
            Les espaces sont acceptés : une phrase de passe est une bonne idée.
        </p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email', $request->query('email')) }}" required autocomplete="username"
                       class="field-input mt-1">
                @error('email')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="field-label">Nouveau mot de passe</label>
                <input id="password" name="password" type="password" required autofocus autocomplete="new-password" maxlength="64"
                       class="field-input mt-1">
                @error('password')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="field-label">Confirmer le mot de passe</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" maxlength="64"
                       class="field-input mt-1">
            </div>

            <button type="submit" class="btn btn-primary w-full">
                Enregistrer le mot de passe
            </button>
        </form>

        <p class="mt-4 text-center text-sm">
            <a href="{{ route('password.request') }}" class="link-content">Demander un nouveau lien</a>
        </p>
    </div>
</x-layouts.app>
