@extends('layouts.site')
@section('titre', __('Sécurité et données'))
@section('description', __('Comment GEST\'PARC protège les données des écoles, des élèves et des familles : espaces séparés, accès par rôle, mots de passe protégés, sauvegardes quotidiennes et connexion chiffrée.'))

@php
    $mesures = [
        ['ecole', __('Chaque école à part'), __('Une école ne voit jamais les données d\'une autre.')],
        ['utilisateurs', __('Accès selon le rôle'), __('Comptable, enseignant, parent : chacun voit ce qui le concerne.')],
        ['cles', __('Mots de passe illisibles'), __('Enregistrés chiffrés. Le provisoire est changé à la 1re connexion.')],
        ['cadenas', __('Connexions surveillées'), __('Blocage après plusieurs essais manqués.')],
        ['sauvegarde', __('Sauvegarde chaque nuit'), __('Une copie complète, pour tout restaurer si besoin.')],
        ['bouclier', __('Connexion chiffrée'), __('Tous les échanges passent en https.')],
        ['document', __('Journal des actions'), __('Qui a fait quoi, et quand.')],
        ['export', __('Vos données restent à vous'), __('Export PDF ou Excel à tout moment.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :titre="__('Les données de vos élèves sont protégées.')"
        :texte="__('Voici, concrètement, comment nous protégeons les informations des enfants et de leurs familles.')" />

    <section class="py-20 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Huit protections, actives tout le temps.')" />
            <div class="mt-14 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($mesures as [$icone, $titre, $texte])
                    <article data-reveal class="text-center">
                        <x-site.icone :nom="$icone" class="mx-auto h-7 w-7 text-primary-600 dark:text-primary-400" />
                        <h3 class="mt-4 font-semibold tracking-tight">{{ $titre }}</h3>
                        <p class="mx-auto mt-2 max-w-[15rem] text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="border-t border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02] lg:py-24">
        <div class="mx-auto max-w-3xl px-4 text-center sm:px-6 lg:px-8">
            <h2 data-reveal class="{{ \App\Support\Site::TITRE }}">{{ __('Vos données vous appartiennent.') }}</h2>
            <div class="mt-5 space-y-4 text-lg text-gray-600 dark:text-gray-400">
                <p data-reveal>{{ __('GEST’PARC les utilise seulement pour faire fonctionner le service. Elles ne sont ni vendues, ni utilisées pour de la publicité.') }}</p>
                @if (config('site.lieu_donnees'))
                    <p data-reveal>{{ __('Les données sont hébergées :lieu.', ['lieu' => config('site.lieu_donnees')]) }}</p>
                @endif
                <p data-reveal><a href="{{ route('site.confidentialite') }}" class="group inline-flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">{{ __('Lire la politique de confidentialité') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a></p>
            </div>
        </div>
    </section>

    <x-site.appel :titre="__('Des questions sur la sécurité ?')" :texte="__('Nous vous expliquons tout pendant la démonstration.')" />
@endsection
