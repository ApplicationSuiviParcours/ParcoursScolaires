{{-- Tableau de liste : barre d'outils (recherche et filtres, dans un formulaire GET), filtres actifs, lignes, pages.
     <x-ui.tableau :liste="$eleves" :actifs="['classe_id' => 'Classe : 6e A']">
         <x-slot:outils> <x-ui.recherche /> <x-ui.filtres>…</x-ui.filtres> </x-slot:outils>
         <x-slot:tete> <th class="{{ Ui::TH }}">Nom</th> … </x-slot:tete>
         @foreach(…) <tr>…</tr> @endforeach
         <x-slot:vide> <x-ui.vide titre="…" /> </x-slot:vide>
     </x-ui.tableau> --}}
@props(['liste' => null, 'actifs' => []])
@php $actifs = array_filter($actifs, fn ($libelle) => filled($libelle)); @endphp
{{-- Pas d'overflow-hidden sur la carte : le panneau des filtres doit pouvoir dépasser --}}
<div {{ $attributes->merge(['class' => \App\Support\Ui::CARTE]) }}>
    @isset($outils)
        <form method="GET" class="flex flex-col gap-3 border-b border-gray-100 px-4 py-3 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
            {{ $outils }}
        </form>
    @endisset

    @if($actifs)
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 bg-gray-50/60 px-4 py-2.5 text-sm dark:border-white/10 dark:bg-white/[0.02]">
            <span class="text-gray-500 dark:text-gray-400">Filtres actifs</span>
            @foreach($actifs as $cle => $libelle)
                <a href="{{ request()->fullUrlWithoutQuery([$cle, 'page']) }}" class="inline-flex items-center gap-1 rounded-md border border-primary-200 bg-primary-50 py-0.5 pl-2 pr-1 text-xs font-medium text-primary-700 hover:bg-primary-100 dark:border-primary-500/30 dark:bg-primary-500/10 dark:text-primary-300">
                    {{ $libelle }}
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span class="sr-only">Retirer ce filtre</span>
                </a>
            @endforeach
            <a href="{{ request()->fullUrlWithoutQuery([...array_keys($actifs), 'page']) }}" class="ml-auto text-xs font-medium text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">Tout effacer</a>
        </div>
    @endif

    @if($liste && $liste->isEmpty() && isset($vide))
        {{ $vide }}
    @else
        <div class="overflow-x-auto {{ isset($outils) || $actifs ? '' : 'rounded-t-2xl' }} {{ $liste && method_exists($liste, 'hasPages') && ($liste->hasPages() || $liste->total() > \App\Support\Pagination::CHOIX[0]) ? '' : 'rounded-b-2xl' }}">
            <table class="{{ \App\Support\Ui::TABLEAU }}">
                @isset($tete)<thead class="{{ \App\Support\Ui::TETE }}"><tr>{{ $tete }}</tr></thead>@endisset
                <tbody class="{{ \App\Support\Ui::LIGNES }}">{{ $slot }}</tbody>
            </table>
        </div>
    @endif

    @if($liste)<x-pagination :liste="$liste" />@endif
</div>
