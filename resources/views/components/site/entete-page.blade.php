{{-- En-tête d'une page intérieure du site --}}
@props(['surtitre' => null, 'titre', 'texte' => null])
<section class="relative overflow-hidden border-b border-gray-100 pt-20 dark:border-white/10">
    <div aria-hidden="true" class="quadrillage absolute inset-0"></div>
    <div aria-hidden="true" data-reveal="panneau" class="absolute inset-y-0 right-0 hidden w-[26%] lg:block"><span class="block h-full w-full bg-primary-100 dark:bg-primary-500/10"></span></div>
    <div class="relative mx-auto max-w-7xl px-4 pb-20 pt-16 sm:px-6 lg:px-8 lg:pb-28 lg:pt-24">
        @if($surtitre)<p data-reveal class="text-sm font-medium uppercase tracking-[0.2em] text-primary-700 dark:text-primary-300">{{ $surtitre }}</p>@endif
        <h1 data-split class="mt-5 max-w-4xl text-[clamp(2.6rem,6vw,5.2rem)] font-semibold leading-[1] tracking-[-0.035em]">{{ $titre }}</h1>
        @if($texte)<p data-reveal data-delai="450" class="mt-8 max-w-2xl text-lg leading-relaxed text-gray-600 dark:text-gray-300">{{ $texte }}</p>@endif
        @if(trim($slot))<div data-reveal data-delai="600" class="mt-10 flex flex-col gap-3 sm:flex-row">{{ $slot }}</div>@endif
    </div>
</section>
