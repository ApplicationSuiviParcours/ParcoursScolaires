{{-- Dernier bloc d'une page : inviter à demander une démo --}}
@props(['titre' => null, 'texte' => null])
<section class="px-4 py-20 sm:px-6">
    <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-8 rounded-3xl bg-gradient-to-br from-primary-600 to-primary-900 p-8 text-white sm:p-12 lg:flex-row lg:items-center">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-bold sm:text-3xl">{{ $titre ?? __('Voyez GEST\'PARC avec les besoins de votre école') }}</h2>
            <p class="mt-3 text-white/80">{{ $texte ?? __('Nous vous présentons l\'application en direct, nous répondons à vos questions et nous préparons avec vous la mise en place.') }}</p>
        </div>
        <a href="{{ route('site.demo') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-primary-700 shadow-sm hover:bg-primary-50 dark:bg-white dark:text-primary-700 dark:hover:bg-primary-50">
            {{ __('Demander une démo') }}
            <x-site.icone nom="fleche" class="h-4 w-4" />
        </a>
    </div>
</section>
