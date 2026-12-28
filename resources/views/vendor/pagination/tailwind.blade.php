{{-- Pagination de toutes les listes du site : pages, et choix du nombre de lignes (5 par défaut). --}}
@php
    $choix = \App\Support\Pagination::CHOIX;
    $parPage = $paginator->perPage();
    $total = method_exists($paginator, 'total') ? $paginator->total() : null;
    $nomPage = $paginator->getPageName();
    $lienTaille = fn (int $n) => request()->fullUrlWithQuery([$nomPage => null, 'par_page' => $n]);
    $case = 'inline-flex h-9 min-w-9 items-center justify-center rounded-full px-3 text-sm font-medium';
    $actif = 'bg-primary-600 text-white';
    $lien = 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10';
    $inactif = 'text-gray-300 dark:text-gray-600 cursor-not-allowed';
@endphp

@if ($paginator->hasPages() || ($total !== null && $total > $choix[0]))
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 text-sm text-gray-600 dark:text-gray-400">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            @if ($total !== null)
                <p>
                    @if ($paginator->firstItem())
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span> sur
                    @endif
                    <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $total }}</span>
                </p>
            @endif
            <div class="flex items-center gap-1" role="group" aria-label="Nombre de lignes par page">
                <span class="mr-1">Afficher</span>
                @foreach ($choix as $n)
                    @if ($n === $parPage)
                        <span class="{{ $case }} !h-7 !min-w-7 !px-2 {{ $actif }}" aria-current="true">{{ $n }}</span>
                    @else
                        <a href="{{ $lienTaille($n) }}" class="{{ $case }} !h-7 !min-w-7 !px-2 {{ $lien }}" aria-label="Afficher {{ $n }} lignes par page">{{ $n }}</a>
                    @endif
                @endforeach
            </div>
        </div>

        @if ($paginator->hasPages())
            <div class="flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span class="{{ $case }} {{ $inactif }}" aria-disabled="true" aria-label="Page précédente">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $case }} {{ $lien }}" aria-label="Page précédente">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                @endif

                {{-- Sur téléphone : « Page 2 sur 9 » ; sur grand écran : les numéros --}}
                @if ($total !== null)
                    <span class="px-2 sm:hidden">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>
                @endif
                <span class="hidden items-center gap-1 sm:flex">
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="{{ $case }} px-1 text-gray-400" aria-hidden="true">…</span>
                        @endif
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span class="{{ $case }} {{ $actif }}" aria-current="page">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" class="{{ $case }} {{ $lien }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </span>

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $case }} {{ $lien }}" aria-label="Page suivante">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @else
                    <span class="{{ $case }} {{ $inactif }}" aria-disabled="true" aria-label="Page suivante">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </span>
                @endif
            </div>
        @endif
    </nav>
@endif
