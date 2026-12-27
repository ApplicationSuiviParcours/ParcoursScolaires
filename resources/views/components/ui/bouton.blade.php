{{-- Bouton ou lien en forme de bouton :
     <x-ui.bouton href="…" genre="principal|secondaire|discret|danger" taille="petit" icone="plus">Texte</x-ui.bouton> --}}
@props(['href' => null, 'genre' => 'principal', 'taille' => 'normal', 'icone' => null, 'type' => 'button'])
@php
    $chemins = [
        'plus' => 'M12 4v16m8-8H4',
        'import' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12',
        'export' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4',
        'fleche' => 'M7 17L17 7M17 7H8M17 7v9',
        'retour' => 'M10 19l-7-7m0 0l7-7m-7 7h18',
        'crayon' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        'imprimer' => 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z',
    ];
    $classes = \App\Support\Ui::bouton($genre, $taille);
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icone)<svg class="h-4 w-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $chemins[$icone] ?? $icone }}"/></svg>@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icone)<svg class="h-4 w-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $chemins[$icone] ?? $icone }}"/></svg>@endif
        {{ $slot }}
    </button>
@endif
