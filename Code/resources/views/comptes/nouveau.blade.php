{{-- EF-D-02 : création d'un compte par l'équipe. Aucun champ de mot de passe :
     la personne le choisit elle-même grâce au lien d'activation. --}}
<x-layouts.app titre="Créer un compte">
    <div class="card mx-auto max-w-xl p-6">
        <h1 class="section-title">Créer un compte</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">
            La personne recevra un e-mail avec un lien pour choisir elle-même son mot de passe.
            Le lien est valable 72 heures. Aucun mot de passe n'est envoyé par e-mail.
        </p>

        @if (session('status'))
            <p class="alert alert-success mt-4" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('comptes.store') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="name" class="field-label">Nom et prénom</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="off"
                       class="field-input mt-1">
                @error('name')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="off"
                       class="field-input mt-1">
                @error('email')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="role" class="field-label">Rôle dans ce Jardin</label>
                <select id="role" name="role" required class="field-input mt-1">
                    @foreach ($roles as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('role', 'adherent') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
                @error('role')
                    <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary">
                Créer le compte et envoyer le lien
            </button>
        </form>
    </div>
</x-layouts.app>
