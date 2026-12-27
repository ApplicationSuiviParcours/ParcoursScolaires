@extends('layouts.site')
@section('titre', __('Sécurité et données'))
@section('description', __('Comment GEST\'PARC protège les données des écoles, des élèves et des familles : espaces séparés, accès par rôle, mots de passe protégés, sauvegardes quotidiennes et connexion chiffrée.'))

@php
    $mesures = [
        ['ecole', __('Chaque école dans son espace'), __('Les données d\'une école ne sont jamais visibles par une autre école. Cette séparation est appliquée partout dans l\'application et vérifiée par des tests automatiques.')],
        ['utilisateurs', __('Chacun voit ce qui le concerne'), __('Un comptable voit les finances, un enseignant ses classes, un parent uniquement ses propres enfants. Les élèves et les parents n\'ont pas accès au site de gestion.')],
        ['cles', __('Mots de passe protégés'), __('Les mots de passe sont enregistrés sous une forme illisible : personne, même pas notre équipe, ne peut les lire. Un mot de passe provisoire doit être changé à la première connexion.')],
        ['cadenas', __('Connexions surveillées'), __('Après plusieurs essais manqués, la connexion est bloquée quelques minutes. Sur le mobile, il faut se reconnecter après 30 jours, ce qui protège un téléphone perdu ou volé.')],
        ['sauvegarde', __('Sauvegarde chaque nuit'), __('Une copie complète des données est faite automatiquement chaque nuit, pour pouvoir tout restaurer en cas de problème.')],
        ['bouclier', __('Connexion chiffrée'), __('Les échanges entre votre navigateur ou votre téléphone et GEST’PARC passent par une connexion chiffrée (https). Le site est aussi protégé contre les pièges les plus courants du web.')],
        ['document', __('Journal des actions'), __('Les actions importantes sont enregistrées : qui a fait quoi, et quand. La direction peut le consulter à tout moment.')],
        ['export', __('Vos données restent à vous'), __('L\'école peut exporter ses listes, ses notes et ses journaux en PDF ou en Excel à tout moment, même pendant la période de lecture seule.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :titre="__('Les données de vos élèves sont protégées.')"
        :texte="__('Une école confie à GEST’PARC des informations sur des enfants et leurs familles. Voici, concrètement, comment nous les protégeons.')" />

    <section class="py-20 lg:py-24">
        <div class="mx-auto grid max-w-7xl gap-x-10 gap-y-12 px-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            @foreach ($mesures as [$icone, $titre, $texte])
                <article data-reveal class="border-t border-gray-200 pt-6 dark:border-white/10">
                    <x-site.icone :nom="$icone" class="h-6 w-6 text-primary-600 dark:text-primary-400" />
                    <h2 class="mt-4 text-lg font-semibold tracking-tight">{{ $titre }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="bg-[#0b0f17] py-20 text-white lg:py-24">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <h2 data-reveal class="{{ \App\Support\Site::TITRE }}">{{ __('Vos données vous appartiennent.') }}</h2>
            <div class="space-y-5 text-lg leading-relaxed text-white/70">
                <p data-reveal>{{ __('L\'école reste responsable des données de ses élèves, de ses familles et de son personnel. GEST’PARC les traite uniquement pour faire fonctionner le service, ne les vend pas et ne les utilise pas pour de la publicité.') }}</p>
                @if (config('site.lieu_donnees'))
                    <p data-reveal>{{ __('Les données sont hébergées :lieu.', ['lieu' => config('site.lieu_donnees')]) }}</p>
                @endif
                <p data-reveal>{{ __('Pour en savoir plus, lisez notre') }} <a href="{{ route('site.confidentialite') }}" class="font-medium text-white underline decoration-primary-400 underline-offset-4 hover:decoration-white">{{ __('politique de confidentialité') }}</a>.</p>
            </div>
        </div>
    </section>

    <x-site.appel :titre="__('Des questions sur la sécurité ?')" :texte="__('Nous vous expliquons en détail comment vos données sont protégées pendant la démonstration.')" />
@endsection
