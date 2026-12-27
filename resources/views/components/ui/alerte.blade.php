{{-- Message à l'utilisateur : <x-ui.alerte type="succes|erreur|attention|info" titre="…">texte</x-ui.alerte> --}}
@props(['type' => 'info', 'titre' => null, 'fermable' => false])
@php
    $styles = [
        'succes' => ['border-green-200 bg-green-50 text-green-800', 'text-green-600', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
        'erreur' => ['border-red-200 bg-red-50 text-red-800', 'text-red-600', 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        'attention' => ['border-amber-200 bg-amber-50 text-amber-900', 'text-amber-600', 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
        'info' => ['border-primary-200 bg-primary-50 text-primary-900', 'text-primary-600', 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
    [$couleurs, $icone, $chemin] = $styles[$type] ?? $styles['info'];
@endphp
<div {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-lg border p-4 text-sm $couleurs", 'role' => in_array($type, ['erreur', 'attention']) ? 'alert' : 'status']) }}
     @if($fermable) x-data="{ visible: true }" x-show="visible" @endif>
    <svg class="mt-0.5 h-5 w-5 flex-shrink-0 {{ $icone }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $chemin }}"/></svg>
    <div class="min-w-0 flex-1">
        @if($titre)<p class="font-semibold">{{ $titre }}</p>@endif
        <div @class(['mt-1' => $titre])>{{ $slot }}</div>
    </div>
    @if($fermable)
        <button type="button" @click="visible = false" class="-m-1 rounded p-1 opacity-70 hover:opacity-100" aria-label="Fermer">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    @endif
</div>
