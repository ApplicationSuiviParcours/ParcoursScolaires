{{-- En-tête d'une page intérieure du site : titre centré, phrase d'introduction, boutons --}}
@props(['surtitre' => null, 'titre', 'texte' => null])
<section class="border-b border-gray-100 bg-gray-50 pt-20 dark:border-white/10 dark:bg-white/[0.02]">
    <div class="mx-auto max-w-7xl px-4 pb-16 pt-14 text-center sm:px-6 lg:px-8 lg:pb-20 lg:pt-16">
        <h1 data-reveal class="mx-auto max-w-3xl font-display text-[clamp(2.2rem,4.2vw,3.4rem)] font-semibold leading-[1.08] tracking-[-0.025em]">{{ $titre }}</h1>
        @if($texte)<p data-reveal data-delai="120" class="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-gray-600 dark:text-gray-300">{{ $texte }}</p>@endif
        @if(trim($slot))<div data-reveal data-delai="200" class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">{{ $slot }}</div>@endif
    </div>
</section>
