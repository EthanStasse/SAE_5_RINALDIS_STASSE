<div class="space-y-8" wire:poll.60s>
    <h1 class="page-title">Alertes des serres</h1>

    <section aria-labelledby="titre-en-cours" class="space-y-3">
        <h2 id="titre-en-cours" class="section-title">En cours</h2>

        @forelse ($enCours as $alerte)
            <article class="rounded-xl border border-[var(--border)] border-l-4 border-l-red-600 bg-[var(--surface)] p-4 shadow-sm" wire:key="alerte-{{ $alerte->id }}">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="font-medium text-[var(--danger-text)]">{{ $alerte->type->libelle() }}
                        @if ($alerte->serre)
                            — <a href="{{ route('serres.show', $alerte->serre) }}" class="text-[var(--danger-text)] hover:underline">{{ $alerte->serre->nom }}</a>
                        @endif
                    </p>
                    <p class="text-sm text-[var(--text-muted)]">depuis le {{ $alerte->debut_le->timezone('Europe/Paris')->format('d/m à H\hi') }}</p>
                </div>
                <p class="mt-1">{{ $alerte->message }}</p>
                @if ($alerte->notifiee_le)
                    <p class="mt-1 text-xs text-[var(--text-muted)]">E-mail envoyé le {{ $alerte->notifiee_le->timezone('Europe/Paris')->format('d/m à H\hi') }}</p>
                @endif
            </article>
        @empty
            <p class="alert alert-success rounded-xl px-4 py-3">Aucune alerte en cours : toutes les serres sont dans leurs seuils.</p>
        @endforelse
    </section>

    <section aria-labelledby="titre-historique" class="space-y-3">
        <h2 id="titre-historique" class="section-title">Terminées ces {{ \App\Livewire\Alertes\ListeAlertes::JOURS_HISTORIQUE }} derniers jours</h2>

        @if ($historique->isEmpty())
            <div class="card empty-state">Aucune alerte terminée récemment.</div>
        @else
            <div class="card overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Serre</th>
                            <th scope="col">Alerte</th>
                            <th scope="col">Début</th>
                            <th scope="col">Fin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($historique as $alerte)
                            <tr wire:key="historique-{{ $alerte->id }}">
                                <td class="font-medium">{{ $alerte->serre?->nom }}</td>
                                <td>{{ $alerte->message }}</td>
                                <td class="whitespace-nowrap text-[var(--text-muted)]">{{ $alerte->debut_le->timezone('Europe/Paris')->format('d/m H\hi') }}</td>
                                <td class="whitespace-nowrap text-[var(--text-muted)]">{{ $alerte->fin_le?->timezone('Europe/Paris')->format('d/m H\hi') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
