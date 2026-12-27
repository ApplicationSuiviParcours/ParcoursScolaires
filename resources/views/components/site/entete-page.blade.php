{{-- En-tête d'une page intérieure du site --}}
@props(['surtitre' => null, 'titre', 'texte' => null])
<section class="relative overflow-hidden border-b border-gray-100 dark:border-white/10">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-b from-primary-50 to-white dark:from-primary-500/10 dark:to-transparent"></div>
    <div class="relative mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
        @if($surtitre)<p class="text-sm font-semibold uppercase tracking-wide text-primary-700 dark:text-primary-300">{{ $surtitre }}</p>@endif
        <h1 class="mt-3 max-w-3xl text-4xl font-bold leading-tight tracking-tight sm:text-5xl">{{ $titre }}</h1>
        @if($texte)<p class="mt-5 max-w-2xl text-lg text-gray-600 dark:text-gray-300">{{ $texte }}</p>@endif
        @if(trim($slot))<div class="mt-8 flex flex-col gap-3 sm:flex-row">{{ $slot }}</div>@endif
    </div>
</section>
