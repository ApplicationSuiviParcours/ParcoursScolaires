{{-- En-tête des pages d'accès : @include('layouts.partials.entete-invite', ['titre' => '…', 'texte' => '…', 'icone' => 'chemin svg']) --}}
<div class="mb-8 text-center">
    <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300">
        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icone }}"/></svg>
    </div>
    <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $titre }}</h1>
    @isset($texte)<p class="mx-auto mt-2 max-w-sm text-sm text-gray-500 dark:text-gray-400">{{ $texte }}</p>@endisset
</div>
