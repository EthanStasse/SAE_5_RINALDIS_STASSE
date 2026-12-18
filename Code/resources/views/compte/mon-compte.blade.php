{{-- EF-D-14 : page adhérent minimale. EF-D-03 : changement de mot de passe avec l'ancien.
     Les coordonnées sont en lecture seule : l'e-mail est l'identifiant et le canal de
     récupération ; le modifier passe par l'équipe du Jardin (évite la prise de compte). --}}
@php
    $compte = auth()->user();
    $jardins = \App\Models\Structure::query()->whereIn('id', $compte->structureIds())->orderBy('nom_commercial')->pluck('nom_commercial');
@endphp

<x-layouts.app titre="Mon compte">
    <div class="mx-auto max-w-xl space-y-6">
        <h1 class="page-title">Mon compte</h1>

        <section class="card p-6">
            <h2 class="section-title">Mes coordonnées</h2>
            <dl class="mt-4 grid grid-cols-3 gap-y-2 text-sm">
                <dt class="text-[var(--text-muted)]">Nom</dt>
                <dd class="col-span-2">{{ $compte->name }}</dd>
                <dt class="text-[var(--text-muted)]">Adresse e-mail</dt>
                <dd class="col-span-2">{{ $compte->email }}</dd>
                <dt class="text-[var(--text-muted)]">Jardin(s)</dt>
                <dd class="col-span-2">{{ $jardins->join(', ') }}</dd>
            </dl>
            <p class="mt-4 text-sm text-[var(--text-muted)]">Une coordonnée à corriger ? Contactez l'équipe de votre Jardin.</p>
        </section>

        <section class="card p-6">
            <h2 class="section-title">Changer mon mot de passe</h2>

            @if (session('status') === 'password-updated')
                <p class="alert alert-success mt-4" role="status">
                    Votre mot de passe a été modifié. Vos autres sessions ouvertes ont été fermées.
                </p>
            @endif

            <p class="mt-1 text-sm text-[var(--text-muted)]">
                Au moins 12 caractères, avec une majuscule, une minuscule, un chiffre et un caractère spécial.
            </p>

            <form method="POST" action="{{ url('/user/password') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="field-label">Mot de passe actuel</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                           class="field-input mt-1">
                    @error('current_password', 'updatePassword')
                        <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="field-label">Nouveau mot de passe</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" maxlength="64"
                           class="field-input mt-1">
                    @error('password', 'updatePassword')
                        <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="field-label">Confirmer le nouveau mot de passe</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" maxlength="64"
                           class="field-input mt-1">
                </div>

                <button type="submit" class="btn btn-primary">Changer mon mot de passe</button>
            </form>
        </section>

        <section class="card p-6">
            <h2 class="section-title">Double authentification</h2>
            <p class="mt-2 text-sm">
                @if ($compte->hasEnabledTwoFactorAuthentication())
                    Activée sur votre compte.
                @else
                    Non activée.
                @endif
                <a href="{{ route('double-authentification') }}" class="link-content">Gérer</a>
            </p>
        </section>
    </div>
</x-layouts.app>
