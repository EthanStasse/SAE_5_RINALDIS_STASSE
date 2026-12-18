<div class="space-y-6">
    <div>
        <a href="{{ route('serres.index') }}" class="action-link">← Serres</a>
        <h1 class="page-title mt-2">Boîtiers de la serre « {{ $serre->nom }} »</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Chaque boîtier capteur s'authentifie auprès de l'application avec son propre jeton.</p>
    </div>

    @if ($confirmation)
        <p class="alert alert-success" role="status">{{ $confirmation }}</p>
    @endif

    @if ($jetonAffiche)
        <div class="space-y-3 rounded-xl border-2 border-amber-400 bg-[var(--warn-soft)] p-5" role="alert" x-data="{ copie: false }">
            <h2 class="section-title text-[var(--warn-text)]">Jeton du boîtier « {{ $boitierDuJeton }} »</h2>
            <p class="text-sm text-[var(--warn-text)]">
                Copiez-le maintenant dans la configuration du boîtier (<code>JETON_BOITIER</code> dans <code>secrets.h</code>).
                <strong>Il ne sera plus jamais affiché</strong> : seule son empreinte est conservée.
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <code class="break-all rounded bg-[var(--surface)] px-3 py-2 font-mono text-sm text-[var(--text)] select-all" x-ref="jeton">{{ $jetonAffiche }}</code>
                <button type="button" class="btn btn-secondary"
                        x-on:click="navigator.clipboard.writeText($refs.jeton.textContent); copie = true">
                    <span x-show="! copie">Copier</span>
                    <span x-show="copie" x-cloak>Copié ✓</span>
                </button>
            </div>
            <button type="button" wire:click="masquerJeton" class="btn bg-amber-600 text-white hover:bg-amber-700">
                J'ai copié le jeton
            </button>
        </div>
    @endif

    <form wire:submit="creer" class="card flex flex-wrap items-end gap-3 p-5">
        <div>
            <label for="nom" class="field-label">Nouveau boîtier</label>
            <input id="nom" type="text" wire:model="nom" maxlength="100" required placeholder="Ex. : Boîtier ESP32 nord"
                   class="field-input mt-1 w-72 max-w-full">
            @error('nom')
                <p class="mt-1 text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary">Déclarer le boîtier</button>
    </form>

    @if ($boitiers->isEmpty())
        <div class="card empty-state">Aucun boîtier n'est déclaré dans cette serre.</div>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Jeton</th>
                        <th scope="col">État</th>
                        <th scope="col">Dernière communication</th>
                        <th scope="col" class="text-right"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($boitiers as $boitier)
                        <tr wire:key="boitier-{{ $boitier->id }}">
                            <td class="font-medium">{{ $boitier->nom }}</td>
                            <td class="font-mono text-[var(--text-muted)]">{{ $boitier->jeton_prefixe }}…</td>
                            <td>
                                @if ($boitier->estRevoque())
                                    <span class="badge badge-danger">Révoqué le {{ $boitier->revoque_le->timezone('Europe/Paris')->format('d/m/Y à H:i') }}</span>
                                @else
                                    <span class="badge badge-accent">Actif</span>
                                @endif
                            </td>
                            <td class="text-[var(--text-muted)]">
                                {{ $boitier->derniere_communication_le?->timezone('Europe/Paris')->format('d/m/Y à H:i') ?? 'Jamais' }}
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <button type="button" wire:click="regenerer({{ $boitier->id }})"
                                        wire:confirm="Générer un nouveau jeton pour « {{ $boitier->nom }} » ? L'ancien cessera immédiatement de fonctionner."
                                        class="action-link">
                                    {{ $boitier->estRevoque() ? 'Réactiver (nouveau jeton)' : 'Nouveau jeton' }}
                                </button>
                                @unless ($boitier->estRevoque())
                                    <button type="button" wire:click="revoquer({{ $boitier->id }})"
                                            wire:confirm="Révoquer « {{ $boitier->nom }} » ? Ses envois seront refusés."
                                            class="action-link action-link-danger">Révoquer</button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
