@extends('layouts.site')
@section('titre', __('Sécurité et données'))
@section('description', __('Comment GEST\'PARC protège les données des écoles, des élèves et des familles : espaces séparés, accès par rôle, mots de passe protégés, sauvegardes quotidiennes et connexion chiffrée.'))

@php
    $mesures = [
        ['ecole', __('Chaque école dans son espace'), __('Les données d\'une école ne sont jamais visibles par une autre école. Cette séparation est appliquée partout dans l\'application et vérifiée par des tests automatiques.')],
        ['utilisateurs', __('Accès selon le rôle'), __('Un comptable voit les finances, un enseignant ses classes, un parent uniquement ses propres enfants. Les élèves et les parents n\'ont pas accès au site de gestion.')],
        ['cles', __('Mots de passe et connexions'), __('Les mots de passe sont enregistrés sous une forme illisible. Après plusieurs essais manqués, la connexion est bloquée quelques minutes.')],
        ['sauvegarde', __('Sauvegarde chaque nuit'), __('Une copie complète des données est faite automatiquement chaque nuit, pour pouvoir tout restaurer en cas de problème.')],
        ['bouclier', __('Connexion chiffrée'), __('Les échanges entre votre navigateur ou votre téléphone et GEST’PARC passent par une connexion chiffrée (https).')],
        ['document', __('Journal et export'), __('Les actions importantes sont enregistrées : qui a fait quoi, et quand. L\'école peut exporter ses données en PDF ou en Excel à tout moment.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :titre="__('Les données de vos élèves sont protégées.')"
        :texte="__('Voici, concrètement, comment nous protégeons les informations des enfants et de leurs familles.')" />

    <section class="py-16 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="bg-gray-50 px-6 py-16 dark:bg-white/[0.03] sm:px-12 lg:px-16 lg:py-20">
                <h2 data-reveal class="text-center font-display text-4xl font-medium tracking-tight sm:text-5xl">{{ __('Nos protections') }}</h2>
                <div class="mt-16 grid gap-x-14 gap-y-16 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($mesures as [$icone, $titre, $texte])
                        <article data-reveal>
                            <div class="flex items-start gap-4">
                                <x-site.icone :nom="$icone" class="mt-1 h-7 w-7 flex-shrink-0 text-gray-700 dark:text-gray-300" />
                                <h3 class="font-display text-2xl font-medium leading-snug tracking-tight">{{ $titre }}</h3>
                            </div>
                            <p class="mt-6 text-[15px] leading-8 text-gray-700 dark:text-gray-400">{{ $texte }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="pb-20 pt-4 lg:pb-24">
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

@endsection
