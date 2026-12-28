{{-- Bouton « Filtres » avec le nombre de filtres actifs, qui ouvre un panneau de champs :
     <x-ui.filtres :actifs="2"> <x-ui.champ label="Classe" nom="classe_id">…</x-ui.champ> </x-ui.filtres>
     À placer dans <x-slot:outils> d'un x-ui.tableau (le panneau envoie le même formulaire). --}}
@props(['actifs' => 0])
<div x-data="{ ouvert: false }" @keydown.escape.window="ouvert = false" @click.outside="ouvert = false" class="relative">
    <button type="button" @click="ouvert = !ouvert" :aria-expanded="ouvert" class="{{ \App\Support\Ui::bouton('secondaire') }} relative !px-4">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18l-7 8.5V19l-4 2v-8.5L3 4z"/></svg>
        Filtres
        @if($actifs)<span class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-primary-600 px-1.5 text-xs font-semibold text-white">{{ $actifs }}</span>@endif
    </button>
    <div x-show="ouvert" x-cloak x-transition.origin.top.right
         class="absolute right-0 z-30 mt-2 w-[min(22rem,calc(100vw-2rem))] rounded-xl border border-gray-200 bg-white p-4 shadow-lg dark:border-white/10 dark:bg-[#1c2128]">
        <div class="space-y-4">{{ $slot }}</div>
        <div class="mt-4 flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-white/10">
            <x-ui.bouton genre="discret" taille="petit" :href="url()->current()">Réinitialiser</x-ui.bouton>
            <x-ui.bouton taille="petit" type="submit">Appliquer</x-ui.bouton>
        </div>
    </div>
</div>
