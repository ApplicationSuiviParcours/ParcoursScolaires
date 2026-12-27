{{-- Page de texte (mentions légales, confidentialité, conditions) --}}
@props(['titre', 'misAJour'])
<section class="bg-gray-50 pt-20 dark:bg-white/[0.02]">
    <div class="mx-auto max-w-3xl px-4 pb-0 pt-14 sm:px-6">
        <h1 data-reveal class="font-display text-4xl font-semibold tracking-tight">{{ $titre }}</h1>
        <p data-reveal class="mt-4 text-sm text-gray-500 dark:text-gray-400">{{ __('Dernière mise à jour : :date', ['date' => $misAJour]) }}</p>
        {{-- Onglets entre les trois pages légales --}}
        <nav aria-label="{{ __('Informations légales') }}" class="-mx-4 mt-10 flex gap-1 overflow-x-auto px-4 sm:mx-0 sm:px-0">
            @foreach (['site.mentions' => __('Mentions légales'), 'site.confidentialite' => __('Confidentialité'), 'site.conditions' => __('Conditions')] as $route => $nom)
                @php $ici = request()->routeIs($route); @endphp
                <a href="{{ route($route) }}" @if($ici) aria-current="page" @endif
                   class="relative whitespace-nowrap px-3 py-3 text-sm font-medium transition-colors first:pl-0 {{ $ici ? 'text-gray-950 dark:text-white' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                    {{ $nom }}@if($route === 'site.conditions')<span class="hidden sm:inline"> {{ __('d\'utilisation') }}</span>@endif
                    @if($ici)<span aria-hidden="true" class="absolute bottom-0 left-3 right-3 h-0.5 bg-primary-600 [a:first-child>&]:left-0"></span>@endif
                </a>
            @endforeach
        </nav>
    </div>
</section>
<article class="mx-auto max-w-3xl px-4 py-12 text-gray-700 dark:text-gray-300 sm:px-6
                [&_a]:font-medium [&_a]:text-primary-700 hover:[&_a]:underline dark:[&_a]:text-primary-300
                [&_h2]:mt-10 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-gray-900 dark:[&_h2]:text-gray-100 first:[&_h2]:mt-0
                [&_li]:mt-1.5 [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-6 [&_dl]:mt-3 [&_dt]:mt-3 [&_dt]:font-medium [&_dt]:text-gray-900 dark:[&_dt]:text-gray-100">
    {{ $slot }}
</article>
