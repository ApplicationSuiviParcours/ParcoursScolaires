{{-- Dernier bloc d'une page : inviter à demander une démo, aux couleurs du logo --}}
@props(['titre' => null, 'texte' => null])
@php $telephones = \App\Support\Site::telephones(); @endphp
<section class="bg-white py-16 dark:bg-[#07090d] lg:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div data-reveal class="relative overflow-hidden bg-[#2C4E9A] px-6 py-14 text-center text-white sm:px-12 lg:py-20">
            {{-- Emblème en filigrane et liseré du logo --}}
            <img aria-hidden="true" src="{{ asset('images/logo-gestparc-embleme.png') }}" alt="" class="pointer-events-none absolute -bottom-24 -left-20 w-80 select-none opacity-[0.08]">
            <img aria-hidden="true" src="{{ asset('images/logo-gestparc-embleme.png') }}" alt="" class="pointer-events-none absolute -right-16 -top-20 hidden w-72 select-none opacity-[0.08] md:block">
            <div aria-hidden="true" class="absolute inset-x-0 top-0 flex h-1"><span class="flex-1 bg-[#F2BA22]"></span><span class="flex-1 bg-[#713F7E]"></span></div>

            <div class="relative mx-auto max-w-2xl">
                <h2 class="{{ \App\Support\Site::TITRE }}">{{ $titre ?? __('Voyez GEST’PARC avec les besoins de votre école.') }}</h2>
                <p class="mx-auto mt-5 max-w-xl text-lg text-white/80">{{ $texte ?? __('Une présentation en direct et gratuite, adaptée à votre école.') }}</p>

                <div class="mt-9 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ route('site.demo') }}" class="group inline-flex items-center justify-center gap-2 bg-[#F2BA22] px-6 py-3.5 text-sm font-semibold text-[#1a1230] transition duration-300 hover:bg-[#ffcd45]">
                        {{ __('Demander une démo') }}
                        <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" />
                    </a>
                    @unless (request()->routeIs('site.fonctionnalites'))
                        <a href="{{ route('site.fonctionnalites') }}" class="inline-flex items-center justify-center gap-2 border border-white/30 px-6 py-3.5 text-sm font-semibold text-white transition duration-300 hover:border-white hover:bg-white/10">{{ __('Voir les fonctionnalités') }}</a>
                    @endunless
                </div>
            </div>

            {{-- Ce que comprend la démonstration --}}
            <ul class="relative mx-auto mt-12 grid max-w-3xl gap-4 border-t border-white/15 pt-8 text-sm text-white/85 sm:grid-cols-3">
                @foreach ([['verifie', __('Gratuite')], ['horloge', __('En direct, avec vous')], ['reglages', __('Mise en place accompagnée')]] as [$icone, $point])
                    <li class="flex items-center justify-center gap-2.5"><x-site.icone :nom="$icone" class="h-5 w-5 text-[#F2BA22]" />{{ $point }}</li>
                @endforeach
            </ul>

            @if ($telephones)
                <p class="relative mt-6 text-sm text-white/70">
                    {{ __('Ou appelez-nous :') }}
                    @foreach ($telephones as $tel)<a href="tel:{{ $tel['lien'] }}" class="whitespace-nowrap font-semibold text-white hover:text-[#F2BA22]">{{ $tel['affiche'] }}</a>@if(! $loop->last) <span class="text-white/40">·</span> @endif @endforeach
                </p>
            @endif
        </div>
    </div>
</section>
