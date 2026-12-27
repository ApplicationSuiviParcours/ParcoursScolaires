{{-- Dernier bloc d'une page : inviter à demander une démo --}}
@props(['titre' => null, 'texte' => null])
<section class="bg-gray-950 text-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-20 sm:px-6 lg:flex-row lg:items-end lg:justify-between lg:px-8 lg:py-24">
        <div class="max-w-2xl">
            <h2 data-reveal class="text-3xl font-semibold leading-tight tracking-tight sm:text-4xl sm:leading-[1.15] lg:text-[2.75rem]">{{ $titre ?? __('Voyez GEST’PARC avec les besoins de votre école.') }}</h2>
            <p data-reveal class="mt-5 text-lg leading-relaxed text-white/70">{{ $texte ?? __('Nous vous présentons l\'application en direct, nous répondons à vos questions et nous préparons avec vous la mise en place.') }}</p>
        </div>
        <a data-reveal href="{{ route('site.demo') }}" class="group inline-flex flex-shrink-0 items-center justify-center gap-2 bg-white px-6 py-3.5 text-sm font-semibold text-gray-950 transition duration-300 hover:bg-primary-200">
            {{ __('Demander une démo') }}
            <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" />
        </a>
    </div>
</section>
