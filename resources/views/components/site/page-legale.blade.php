{{-- Page de texte (mentions légales, confidentialité, conditions) --}}
@props(['titre', 'misAJour'])
<section class="relative overflow-hidden border-b border-gray-100 bg-gray-50 pt-20 dark:border-white/10 dark:bg-white/[0.02]">
    <div aria-hidden="true" class="quadrillage absolute inset-0"></div>
    <div class="relative mx-auto max-w-3xl px-4 py-16 sm:px-6">
        <h1 data-split class="text-5xl font-semibold tracking-[-0.03em]">{{ $titre }}</h1>
        <p data-reveal class="mt-4 text-sm text-gray-500 dark:text-gray-400">{{ __('Dernière mise à jour : :date', ['date' => $misAJour]) }}</p>
    </div>
</section>
<article class="mx-auto max-w-3xl px-4 py-12 text-gray-700 dark:text-gray-300 sm:px-6
                [&_a]:font-medium [&_a]:text-primary-700 hover:[&_a]:underline dark:[&_a]:text-primary-300
                [&_h2]:mt-10 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-gray-900 dark:[&_h2]:text-gray-100 first:[&_h2]:mt-0
                [&_li]:mt-1.5 [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-6 [&_dl]:mt-3 [&_dt]:mt-3 [&_dt]:font-medium [&_dt]:text-gray-900 dark:[&_dt]:text-gray-100">
    {{ $slot }}
</article>
