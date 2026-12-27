{{-- Carte blanche : <x-ui.carte titre="…" :lien="url" lien-texte="Tout voir"> … <x-slot:action>…</x-slot:action></x-ui.carte> --}}
@props(['titre' => null, 'sousTitre' => null, 'lien' => null, 'lienTexte' => 'Tout voir', 'serre' => false])
<section {{ $attributes->merge(['class' => \App\Support\Ui::CARTE . ' flex flex-col']) }}>
    @if($titre || isset($action) || $lien)
        <header class="flex items-start justify-between gap-3 px-5 pt-5 {{ $serre ? 'pb-3' : '' }}">
            <div class="min-w-0">
                @if($titre)<h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $titre }}</h2>@endif
                @if($sousTitre)<p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">{{ $sousTitre }}</p>@endif
            </div>
            @isset($action)
                <div class="flex flex-shrink-0 items-center gap-2">{{ $action }}</div>
            @elseif($lien)
                <a href="{{ $lien }}" title="{{ $lienTexte }}" class="-mr-1 -mt-1 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-white/20 dark:text-gray-200 dark:hover:bg-white/5">
                    <span class="sr-only">{{ $lienTexte }}{{ $titre ? ' : ' . $titre : '' }}</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H8M17 7v9"/></svg>
                </a>
            @endisset
        </header>
    @endif
    <div class="{{ $serre ? '' : 'p-5' }} {{ ($titre || $lien) && ! $serre ? 'pt-4' : '' }} flex-1">{{ $slot }}</div>
</section>
