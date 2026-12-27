{{-- Dernier bloc d'une page : inviter à demander une démo --}}
@props(['titre' => null, 'texte' => null])
<section class="bg-gray-950 text-white">
    <div class="mx-auto max-w-3xl px-4 py-20 text-center sm:px-6 lg:px-8 lg:py-24">
        <h2 data-reveal class="{{ \App\Support\Site::TITRE }}">{{ $titre ?? __('Voyez GEST’PARC avec les besoins de votre école.') }}</h2>
        <p data-reveal class="mx-auto mt-5 max-w-xl text-lg text-white/70">{{ $texte ?? __('Une présentation en direct et gratuite, adaptée à votre école.') }}</p>
        <div data-reveal class="mt-9 flex flex-col justify-center gap-3 sm:flex-row">
            <a href="{{ route('site.demo') }}" class="group inline-flex items-center justify-center gap-2 bg-white px-6 py-3.5 text-sm font-semibold text-gray-950 transition duration-300 hover:bg-primary-200">
                {{ __('Demander une démo') }}
                <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" />
            </a>
            @unless (request()->routeIs('site.fonctionnalites'))
            <a href="{{ route('site.fonctionnalites') }}" class="inline-flex items-center justify-center gap-2 border border-white/25 px-6 py-3.5 text-sm font-semibold text-white transition duration-300 hover:border-white">{{ __('Voir les fonctionnalités') }}</a>
            @endunless
        </div>
    </div>
</section>
