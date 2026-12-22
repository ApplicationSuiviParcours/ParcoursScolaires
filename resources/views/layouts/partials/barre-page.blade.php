{{-- En-tête standard sous la barre du haut : fil d'Ariane et sous-titre à gauche, boutons à droite --}}
@if($entete['fil'] || $entete['sousTitre'] || $entete['actions'])
<div class="px-4 pt-5 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            @if(count($entete['fil']) > 1)
                <nav aria-label="Fil d'Ariane" class="mb-1">
                    <ol class="flex flex-wrap items-center gap-1 text-xs text-gray-500 dark:text-gray-400">
                        @foreach($entete['fil'] as $i => [$libelle, $lien])
                            @if($i > 0)<li aria-hidden="true" class="text-gray-300">/</li>@endif
                            <li class="truncate max-w-[14rem]">
                                @if($lien && ! $loop->last)
                                    <a href="{{ $lien }}" class="hover:text-blue-900 hover:underline dark:hover:text-white">{{ $libelle }}</a>
                                @else
                                    <span @if($loop->last) aria-current="page" class="text-gray-700 dark:text-gray-200" @endif>{{ $libelle }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>
            @endif
            @if($entete['sousTitre'])
                <p class="text-sm text-gray-600 dark:text-gray-300">{{ $entete['sousTitre'] }}</p>
            @endif
        </div>
        @if($entete['actions'])
            <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                @foreach($entete['actions'] as $action){!! $action !!}@endforeach
            </div>
        @endif
    </div>
</div>
@endif
