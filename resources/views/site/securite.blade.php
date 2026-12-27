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
        ['bouclier', __('Connexion chiffrée'), __('Les échanges entre votre navigateur ou votre téléphone et GEST\'PARC passent par une connexion chiffrée (https). Le site est aussi protégé contre les pièges les plus courants du web.')],
        ['document', __('Journal des actions'), __('Les actions importantes sont enregistrées : qui a fait quoi, et quand. La direction peut le consulter à tout moment.')],
        ['export', __('Vos données restent à vous'), __('L\'école peut exporter ses listes, ses notes et ses journaux en PDF ou en Excel à tout moment, même pendant la période de lecture seule.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :surtitre="__('Sécurité')" :titre="__('Les données de vos élèves sont protégées')"
        :texte="__('Une école confie à GEST\'PARC des informations sur des enfants et leurs familles. Voici, concrètement, comment nous les protégeons.')" />

    <section class="py-16">
        <div class="mx-auto grid max-w-6xl gap-4 px-4 sm:px-6 md:grid-cols-2">
            @foreach ($mesures as [$icone, $titre, $texte])
                <div class="flex gap-5 rounded-2xl border border-gray-200 p-6 dark:border-white/10">
                    <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone :nom="$icone" /></span>
                    <div>
                        <h2 class="font-semibold">{{ $titre }}</h2>
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="border-t border-gray-100 bg-gray-50 py-16 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <h2 class="text-2xl font-bold tracking-tight">{{ __('Données personnelles') }}</h2>
            <div class="mt-6 space-y-4 text-gray-600 dark:text-gray-300">
                <p>{{ __('L\'école reste responsable des données de ses élèves, de ses familles et de son personnel. GEST\'PARC les traite uniquement pour faire fonctionner le service, ne les vend pas et ne les utilise pas pour de la publicité.') }}</p>
                @if (config('site.lieu_donnees'))
                    <p>{{ __('Les données sont hébergées :lieu.', ['lieu' => config('site.lieu_donnees')]) }}</p>
                @endif
                <p>{{ __('Pour en savoir plus, lisez notre') }} <a href="{{ route('site.confidentialite') }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">{{ __('politique de confidentialité') }}</a>.</p>
            </div>
        </div>
    </section>

    <x-site.appel :titre="__('Des questions sur la sécurité ?')" :texte="__('Nous vous expliquons en détail comment vos données sont protégées pendant la démonstration.')" />
@endsection
