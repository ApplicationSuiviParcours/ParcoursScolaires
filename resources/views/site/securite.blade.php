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
    <x-site.entete-page :surtitre="__('Sécurité')" :titre="__('Les données de vos élèves sont protégées.')"
        :texte="__('Une école confie à GEST\'PARC des informations sur des enfants et leurs familles. Voici, concrètement, comment nous les protégeons.')" />

    <section class="py-24">
        <div data-stagger="90" class="mx-auto grid max-w-7xl border-l border-t border-gray-200 px-0 dark:border-white/10 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($mesures as $i => [$icone, $titre, $texte])
                <article data-reveal data-spotlight class="group border-b border-r border-gray-200 p-8 dark:border-white/10">
                    <div class="flex items-center justify-between">
                        <span class="text-sm tabular-nums text-gray-400">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="flex h-11 w-11 items-center justify-center bg-gray-100 text-gray-700 transition duration-500 group-hover:bg-primary-600 group-hover:text-white dark:bg-white/5 dark:text-gray-300"><x-site.icone :nom="$icone" class="h-5 w-5" /></span>
                    </div>
                    <h2 class="mt-12 text-xl font-semibold tracking-tight">{{ $titre }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="relative overflow-hidden bg-[#0b0f17] py-24 text-white">
        <div aria-hidden="true" class="aurore opacity-50"><span></span><span></span><span></span></div>
        <div class="relative mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <h2 data-split class="text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl">{{ __('Vos données vous appartiennent.') }}</h2>
            <div class="space-y-5 text-lg leading-relaxed text-white/70">
                <p data-reveal>{{ __('L\'école reste responsable des données de ses élèves, de ses familles et de son personnel. GEST\'PARC les traite uniquement pour faire fonctionner le service, ne les vend pas et ne les utilise pas pour de la publicité.') }}</p>
                @if (config('site.lieu_donnees'))
                    <p data-reveal>{{ __('Les données sont hébergées :lieu.', ['lieu' => config('site.lieu_donnees')]) }}</p>
                @endif
                <p data-reveal>{{ __('Pour en savoir plus, lisez notre') }} <a href="{{ route('site.confidentialite') }}" class="font-medium text-white underline decoration-primary-400 underline-offset-4 hover:decoration-white">{{ __('politique de confidentialité') }}</a>.</p>
            </div>
        </div>
    </section>

    <x-site.appel :titre="__('Des questions sur la sécurité ?')" :texte="__('Nous vous expliquons en détail comment vos données sont protégées pendant la démonstration.')" />
@endsection
