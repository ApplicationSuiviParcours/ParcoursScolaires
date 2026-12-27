{{-- Titre de section centré, avec une phrase courte facultative --}}
@props(['titre', 'texte' => null, 'sombre' => false])
<div {{ $attributes->merge(['class' => 'mx-auto max-w-2xl text-center']) }}>
    <h2 data-reveal class="{{ \App\Support\Site::TITRE }}">{{ $titre }}</h2>
    @if ($texte)<p data-reveal class="mt-4 text-lg {{ $sombre ? 'text-white/70' : 'text-gray-600 dark:text-gray-400' }}">{{ $texte }}</p>@endif
</div>
