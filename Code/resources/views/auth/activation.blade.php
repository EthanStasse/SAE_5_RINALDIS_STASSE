{{-- EF-D-02 : activation du compte. La personne choisit elle-même son mot de passe. --}}
<x-layouts.app titre="Activer mon compte">
    <div class="card mx-auto mt-12 max-w-sm p-6">
        <h1 class="section-title">Activer mon compte</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">
            Choisissez votre mot de passe : au moins 12 caractères, avec une majuscule, une minuscule,
            un chiffre et un caractère spécial. Les espaces sont acceptés : une phrase de passe est une bonne idée.
        </p>

        <form method="POST" action="{{ route('activation.store') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username"
                       class="field-input mt-1">
                @error('email')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="field-label">Mot de passe</label>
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
                Activer mon compte
            </button>
        </form>
    </div>
</x-layouts.app>
