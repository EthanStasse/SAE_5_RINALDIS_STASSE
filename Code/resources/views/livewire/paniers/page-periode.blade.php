<div class="space-y-6">
    <div>
        <h1 class="page-title">Panier · {{ ucfirst($periode->type) }} du {{ $periode->debut->format('d/m/Y') }} au {{ $periode->fin->format('d/m/Y') }}</h1>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Tolérance : {{ str_replace('.', ',', $periode->tolerance_pourcent) }} %</p>
    </div>

    @if ($confirmation)
        <p class="alert alert-success" role="status">{{ $confirmation }}</p>
    @endif

    @if ($estValidee)
        <p class="alert alert-success" role="status">
            Composition validée
        </p>
    @endif

    <form wire:submit="enregistrerDonnees" class="space-y-6">
        <section class="space-y-3">
            <h2 class="section-title">Stock disponible</h2>
            @if ($legumes->isEmpty())
                <div class="card empty-state">Aucun légume n’est enregistré pour ce Jardin.</div>
            @else
                <div class="card overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Légume</th>
                                <th scope="col" class="num">Prix unitaire</th>
                                <th scope="col" class="num">Plus petite quantité par panier</th>
                                <th scope="col" class="num">Stock disponible</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($legumes as $legume)
                                <tr wire:key="stock-{{ $legume->id }}">
                                    <th scope="row" class="font-medium">{{ $legume->nom }}</th>
                                    <td class="num">{{ str_replace('.', ',', $legume->prix_unitaire) }} €</td>
                                    <td class="num">{{ str_replace('.', ',', $legume->pas) }} {{ $legume->unite }}</td>
                                    <td>
                                        @if ($peutGerer && ! $estValidee)
                                            <label class="sr-only" for="stock-{{ $legume->id }}">Stock de {{ $legume->nom }}</label>
                                            <input id="stock-{{ $legume->id }}" type="text" inputmode="decimal" wire:model="quantitesStock.{{ $legume->id }}" aria-describedby="erreur-stock-{{ $legume->id }}"
                                                   class="field-input w-32 !py-1.5 text-right">
                                            <span class="ml-1">{{ $legume->unite }}</span>
                                            @error('quantitesStock.'.$legume->id)
                                                <span id="erreur-stock-{{ $legume->id }}" class="mt-1 block text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</span>
                                            @enderror
                                        @else
                                            {{ str_replace('.', ',', $stocksEnregistres->get($legume->id)?->quantite ?? '0.000') }} {{ $legume->unite }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="space-y-3">
            <h2 class="section-title">Besoins en paniers</h2>
            @if ($types->isEmpty())
                <div class="card empty-state">Aucun type de panier n’est enregistré pour ce Jardin.</div>
            @else
                <div class="card overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Type de panier</th>
                                <th scope="col" class="num">Prix cible</th>
                                <th scope="col" class="num">Nombre de paniers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($types as $type)
                                <tr wire:key="besoin-{{ $type->id }}">
                                    <th scope="row" class="font-medium">{{ $type->nom }}</th>
                                    <td class="num">{{ str_replace('.', ',', $type->prix_cible) }} €</td>
                                    <td>
                                        @if ($peutGerer && ! $estValidee)
                                            <label class="sr-only" for="besoin-{{ $type->id }}">Nombre de {{ $type->nom }}</label>
                                            <input id="besoin-{{ $type->id }}" type="number" min="0" step="1" wire:model="nombrePaniers.{{ $type->id }}" aria-describedby="erreur-besoin-{{ $type->id }}"
                                                   class="field-input w-32 !py-1.5 text-right">
                                            @error('nombrePaniers.'.$type->id)
                                                <span id="erreur-besoin-{{ $type->id }}" class="mt-1 block text-sm text-[var(--danger-text)]" role="alert">{{ $message }}</span>
                                            @enderror
                                        @else
                                            {{ $besoinsEnregistres->get($type->id)?->nombre_paniers ?? 0 }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($peutGerer && ! $estValidee)
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn btn-primary">
                    Enregistrer le stock et les besoins
                </button>
                <button type="button" wire:click="calculer" class="btn btn-secondary">
                    Calculer
                </button>
                <button type="button" wire:click="valider" class="btn btn-secondary">
                    Valider
                </button>
            </div>
        @endif
    </form>

    @if ($resultat)
        <section class="space-y-4" aria-live="polite">
            <h2 class="section-title">Résultat du calcul</h2>

            @if (! $resultat['reussi'])
                <p class="alert alert-danger" role="alert">
                    {{ $resultat['messageEchec'] }}
                </p>
            @else
                @forelse ($resultat['types'] as $typeResultat)
                    <div class="card overflow-x-auto">
                        <div class="border-b border-[var(--border)] px-4 py-3">
                            <h3 class="font-semibold">{{ $typeResultat['nom'] }}</h3>
                            <p class="mt-1 text-sm text-[var(--text-muted)]">
                                Valeur : {{ $typeResultat['valeur'] }} · Cible : {{ $typeResultat['prixCible'] }} · Écart : {{ $typeResultat['ecart'] }} par panier
                            </p>
                        </div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Légume</th>
                                    <th scope="col" class="num">Quantité par panier</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($typeResultat['legumes'] as $legumeResultat)
                                    <tr>
                                        <th scope="row" class="font-medium">{{ $legumeResultat['nom'] }}</th>
                                        <td class="num">{{ $legumeResultat['quantite'] }} {{ $legumeResultat['unite'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @empty
                    <div class="card empty-state">Aucun besoin en panier n’est enregistré pour cette période.</div>
                @endforelse

                <div class="card space-y-2 p-4">
                    <h3 class="font-semibold">Reste du stock</h3>
                    <ul class="space-y-1 text-sm">
                        @foreach ($resultat['reste'] as $reste)
                            <li>{{ $reste['nom'] }} : {{ $reste['quantite'] }} {{ $reste['unite'] }}</li>
                        @endforeach
                    </ul>
                    <p class="text-sm font-medium">Valeur restante : {{ $resultat['valeurReste'] }}</p>
                </div>
            @endif
        </section>
    @endif
</div>
