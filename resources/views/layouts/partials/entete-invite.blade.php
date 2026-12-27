{{-- En-tête des pages d'accès : @include('layouts.partials.entete-invite', ['titre' => '…', 'texte' => '…']) --}}
<div class="mb-8 text-center">
    <h1 class="text-3xl font-bold tracking-tight text-primary-600 dark:text-primary-400">{{ $titre }}</h1>
    @isset($texte)<p class="mx-auto mt-2 max-w-sm text-sm text-gray-400 dark:text-gray-400">{{ $texte }}</p>@endisset
</div>
