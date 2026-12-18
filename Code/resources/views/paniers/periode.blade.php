<x-layouts.app titre="Panier">
    <div class="mb-5">
        <a href="{{ route('paniers.periodes') }}" class="action-link">
            Retour aux périodes
        </a>
    </div>

    <livewire:paniers.page-periode :periode-id="$periode->id" />
</x-layouts.app>
