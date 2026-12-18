{{-- EF-D-11 : journal des connexions. ENF-RGPD : ce qui est gardé, et combien de temps, est rappelé. --}}
<x-layouts.app titre="Journal des connexions">
    <div class="space-y-4">
        <h1 class="page-title">Journal des connexions</h1>

        <p class="text-sm text-[var(--text-muted)]">
            @if ($reseau)
                Toutes les connexions du réseau, y compris les essais sur des adresses qui n'ont pas de compte.
            @else
                Les connexions des comptes de votre Jardin.
            @endif
            Chaque ligne est conservée 12 mois. Les adresses e-mail et mots de passe saisis ne sont jamais enregistrés.
        </p>

        <div class="card overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Compte</th>
                        <th scope="col">Événement</th>
                        <th scope="col">Adresse IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lignes as $ligne)
                        <tr>
                            <td class="whitespace-nowrap">{{ $ligne->created_at->timezone('Europe/Paris')->format('d/m/Y H:i:s') }}</td>
                            <td>
                                @if ($ligne->user)
                                    {{ $ligne->user->name }}
                                    <span class="block text-xs text-[var(--text-muted)]">{{ $ligne->user->email }}</span>
                                @else
                                    <em class="text-[var(--text-muted)]">Adresse inconnue</em>
                                @endif
                            </td>
                            <td>
                                <span @class([
                                    'badge',
                                    'badge-accent' => $ligne->evenement === \App\Models\JournalConnexion::REUSSIE,
                                    'badge-warn' => $ligne->evenement === \App\Models\JournalConnexion::ECHOUEE,
                                    'badge-danger' => $ligne->evenement === \App\Models\JournalConnexion::BLOCAGE,
                                ])>{{ $ligne->libelle() }}</span>
                            </td>
                            <td class="font-mono">{{ $ligne->ip }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-state">Aucune connexion enregistrée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $lignes->links() }}</div>
    </div>
</x-layouts.app>
