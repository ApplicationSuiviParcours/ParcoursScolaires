{{-- En-tête standard de chaque page : fil d'Ariane, titre, explication, boutons à droite --}}
@if($titrePage || $entete['fil'] || $entete['sousTitre'] || $entete['actions'])
<div class="px-4 pt-6 sm:px-6 lg:pl-1 lg:pr-4">
    @if(count($entete['fil']) > 1)
        <nav aria-label="Fil d'Ariane" class="mb-2">
            <ol class="flex flex-wrap items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400">
                @foreach($entete['fil'] as $i => [$libelle, $lien])
                    @if($i > 0)
                        <li aria-hidden="true"><svg class="h-4 w-4 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></li>
                    @endif
                    <li class="max-w-[14rem] truncate">
                        @if($lien && ! $loop->last)
                            <a href="{{ $lien }}" class="hover:text-gray-900 hover:underline dark:hover:text-white">{{ $libelle }}</a>
                        @else
                            <span @if($loop->last) aria-current="page" class="text-gray-700 dark:text-gray-200" @endif>{{ $libelle }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
    @endif
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            @if($titrePage)
                <h1 class="text-3xl font-semibold tracking-tight text-gray-900 dark:text-white">{{ $titrePage }}</h1>
            @endif
            @if($entete['sousTitre'])
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $entete['sousTitre'] }}</p>
            @endif
        </div>
        @if($entete['actions'])
            <div class="flex flex-shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                @foreach($entete['actions'] as $action){!! $action !!}@endforeach
            </div>
        @endif
    </div>
</div>
@endif
