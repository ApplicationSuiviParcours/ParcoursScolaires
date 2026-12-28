{{-- Bouton « Carte(s) scolaire(s) » avec le choix du format d'impression. --}}
<div class="relative w-full sm:w-auto" x-data="{ ouvert: false }" @click.outside="ouvert = false" @keydown.escape="ouvert = false">
    <button type="button" @click="ouvert = !ouvert" :aria-expanded="ouvert" class="{{ $classes }}">
        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path>
        </svg>
        {{ $libelle }}
        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
    </button>
    <div x-show="ouvert" x-cloak x-transition.opacity class="absolute right-0 z-20 mt-2 w-64 rounded-lg bg-white p-1 shadow-lg ring-1 ring-black/5 dark:ring-white/10">
        <a href="{{ $adresse }}" class="block rounded-md px-3 py-2 text-sm text-gray-800 hover:bg-gray-100">
            <span class="block font-medium">Feuille A4 à découper</span>
            <span class="block text-xs text-gray-600">Recto-verso, avec repères de coupe</span>
        </a>
        <a href="{{ $adresse }}?format=imprimante" class="block rounded-md px-3 py-2 text-sm text-gray-800 hover:bg-gray-100">
            <span class="block font-medium">Imprimante de cartes</span>
            <span class="block text-xs text-gray-600">Une carte par page, au format exact</span>
        </a>
    </div>
</div>
