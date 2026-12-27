{{-- Liste vide : <x-ui.vide titre="Aucun paiement" texte="…"> <x-ui.bouton …/> </x-ui.vide> --}}
@props(['titre', 'texte' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-4 py-8 text-center']) }}>
    <span class="mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-white/5 dark:text-gray-500" aria-hidden="true">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
    </span>
    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $titre }}</p>
    @if($texte)<p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">{{ $texte }}</p>@endif
    @if(trim($slot))<div class="mt-4">{{ $slot }}</div>@endif
</div>
