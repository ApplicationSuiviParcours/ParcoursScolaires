{{-- Dernier bloc d'une page : inviter à demander une démo --}}
@props(['titre' => null, 'texte' => null])
<section class="relative overflow-hidden bg-gray-950 text-white">
    <div aria-hidden="true" class="aurore"><span></span><span></span><span></span></div>
    <div class="relative mx-auto max-w-7xl px-4 py-28 sm:px-6 lg:px-8 lg:py-36">
        <h2 data-split class="max-w-4xl text-4xl font-semibold leading-[1.02] tracking-[-0.03em] sm:text-7xl">{{ $titre ?? __('Voyez GEST\'PARC avec les besoins de votre école.') }}</h2>
        <div class="mt-10 flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
            <p data-reveal class="max-w-xl text-lg leading-relaxed text-white/70">{{ $texte ?? __('Nous vous présentons l\'application en direct, nous répondons à vos questions et nous préparons avec vous la mise en place.') }}</p>
            <a data-reveal href="{{ route('site.demo') }}" class="group inline-flex flex-shrink-0 items-center justify-center gap-3 bg-white px-8 py-5 text-base font-semibold text-gray-950 transition duration-300 hover:bg-primary-300">
                {{ __('Demander une démo') }}
                <x-site.icone nom="fleche" class="h-5 w-5 transition-transform duration-300 group-hover:translate-x-1.5" />
            </a>
        </div>
    </div>
</section>
