<x-layouts.app titre="Panier">
    <div class="mb-5">
        <a href="{{ route('paniers.periodes') }}" class="text-sm text-green-800 dark:text-green-400 underline hover:text-green-950 dark:hover:text-green-300">
            Retour aux périodes
        </a>
    </div>

    <livewire:paniers.page-periode :periode-id="$periode->id" />
</x-layouts.app>
