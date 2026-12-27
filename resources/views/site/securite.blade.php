@extends('layouts.site')
@section('titre', __('Sécurité et données'))
@section('description', __('Comment GEST\'PARC protège les données des écoles, des élèves et des familles : espaces séparés, accès par rôle, mots de passe protégés, sauvegardes quotidiennes et connexion chiffrée.'))

@php
    $mesures = [
        ['ecole', __('Une école, un espace'), __('Les données d\'une école ne sont jamais visibles par une autre école. Cette séparation est appliquée partout et vérifiée par des tests automatiques.')],
        ['utilisateurs', __('Accès selon le rôle'), __('Chacun ne voit que ce dont il a besoin pour son travail. Les élèves et les parents n\'ont pas accès au site de gestion.')],
        ['cles', __('Mots de passe'), __('Ils sont enregistrés sous une forme illisible. Après plusieurs essais manqués, la connexion est bloquée quelques minutes.')],
        ['sauvegarde', __('Sauvegarde chaque nuit'), __('Une copie complète des données est faite automatiquement chaque nuit, pour pouvoir tout restaurer en cas de problème.')],
        ['bouclier', __('Connexion chiffrée'), __('Les échanges entre votre navigateur ou votre téléphone et GEST’PARC passent par une connexion chiffrée (https).')],
        ['document', __('Journal des actions'), __('Les actions importantes sont enregistrées : qui a fait quoi, et quand. L\'administrateur peut le consulter à tout moment.')],
    ];

    // Qui voit quoi : reprend les droits réels de l'application (rôles et routes)
    $colonnes = [__('Élèves'), __('Notes et bulletins'), __('Absences'), __('Paiements'), __('Réglages et comptes')];
    $tout = __('Toute l\'école');
    $roles = [
        [__('Administrateur'), __('Site de gestion'), [$tout, $tout, $tout, $tout, $tout]],
        [__('Comptable'), __('Site de gestion'), [__('Pour les frais'), null, null, $tout, null]],
        [__('Enseignant'), __('Site et application'), [__('Ses classes'), __('Ses classes'), __('Ses classes'), null, null]],
        [__('Parent'), __('Application'), [__('Ses enfants'), __('Ses enfants'), __('Ses enfants'), __('Ses enfants'), null]],
        [__('Élève'), __('Application'), [__('Lui-même'), __('Lui-même'), __('Lui-même'), __('Lui-même'), null]],
    ];

    $engagements = [
        ['cadenas', __('Jamais vendues'), __('Vos données servent seulement à faire fonctionner le service.')],
        ['bouclier', __('Jamais de publicité'), __('Elles ne sont jamais utilisées pour de la publicité.')],
        ['export', __('Exportables'), __('L\'école peut exporter ses données en PDF ou en Excel à tout moment.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :titre="__('Les données de vos élèves sont protégées')"
        :texte="__('Voici, concrètement, comment nous protégeons les informations des enfants et de leurs familles.')" />

    {{-- Nos protections --}}
    <section class="py-20 lg:py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Nos protections')" />
            <div class="mt-16 grid gap-x-14 gap-y-14 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($mesures as [$icone, $titre, $texte])
                    <article data-reveal>
                        <div class="flex items-center gap-4">
                            <x-site.icone :nom="$icone" class="h-7 w-7 flex-shrink-0 text-primary-600 dark:text-primary-400" />
                            <h3 class="font-display text-2xl font-medium tracking-tight">{{ $titre }}</h3>
                        </div>
                        <p class="mt-5 text-[15px] leading-8 text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Qui voit quoi --}}
    <section class="bg-gray-50 py-20 dark:bg-white/[0.03] lg:py-28">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Qui voit quoi')" :texte="__('Chaque compte a un rôle. Le rôle décide de ce qu\'il voit.')" />
            <div data-reveal class="mt-14 hidden overflow-x-auto bg-white md:block shadow-[0_30px_60px_-45px_rgb(15_23_42/.35)] dark:bg-gray-900">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead>
                        <tr class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <th scope="col" class="px-6 py-5 font-medium">{{ __('Rôle') }}</th>
                            @foreach ($colonnes as $colonne)
                                <th scope="col" class="px-4 py-5 font-medium">{{ $colonne }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as [$role, $lieu, $droits])
                            <tr class="odd:bg-gray-50/70 dark:odd:bg-white/[0.03]">
                                <th scope="row" class="px-6 py-4 font-normal">
                                    <span class="block font-semibold text-gray-950 dark:text-white">{{ $role }}</span>
                                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $lieu }}</span>
                                </th>
                                @foreach ($droits as $droit)
                                    <td class="px-4 py-4">
                                        @if ($droit)
                                            <span class="inline-flex items-center gap-2 font-medium {{ $droit === $tout ? 'text-primary-700 dark:text-primary-300' : 'text-gray-800 dark:text-gray-200' }}"><x-site.icone nom="coche" class="h-4 w-4 flex-shrink-0 {{ $droit === $tout ? '' : 'text-gray-400' }}" />{{ $droit }}</span>
                                        @else
                                            <span class="text-gray-300 dark:text-gray-600" aria-label="{{ __('Pas d\'accès') }}">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- Sur téléphone : une liste par rôle --}}
            <div class="mt-12 space-y-3 md:hidden">
                @foreach ($roles as [$role, $lieu, $droits])
                    <div data-reveal class="bg-white px-5 py-5 shadow-[0_20px_40px_-35px_rgb(15_23_42/.35)] dark:bg-gray-900">
                        <p class="flex items-baseline justify-between gap-3"><span class="font-semibold">{{ $role }}</span><span class="text-xs text-gray-500 dark:text-gray-400">{{ $lieu }}</span></p>
                        <ul class="mt-3 space-y-2 text-sm">
                            @foreach ($droits as $n => $droit)
                                @if ($droit)
                                    <li class="flex justify-between gap-4"><span class="text-gray-600 dark:text-gray-400">{{ $colonnes[$n] }}</span><span class="font-medium {{ $droit === $tout ? 'text-primary-700 dark:text-primary-300' : '' }}">{{ $droit }}</span></li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            <p class="mt-5 text-center text-sm text-gray-500 dark:text-gray-400"><span class="hidden md:inline">{{ __('« — » : aucun accès.') }} </span>{{ __('Un parent ne voit jamais les enfants d\'une autre famille.') }}</p>
        </div>
    </section>

    {{-- Engagements --}}
    <section class="py-20 lg:py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Vos données vous appartiennent')" :texte="config('site.lieu_donnees') ? __('Les données sont hébergées :lieu.', ['lieu' => config('site.lieu_donnees')]) : null" />
            <div class="mx-auto mt-14 grid max-w-5xl gap-12 md:grid-cols-3">
                @foreach ($engagements as [$icone, $titre, $texte])
                    <article data-reveal class="text-center">
                        <x-site.icone :nom="$icone" class="mx-auto h-8 w-8 text-primary-600 dark:text-primary-400" />
                        <h3 class="mt-5 font-display text-xl font-medium tracking-tight">{{ $titre }}</h3>
                        <p class="mx-auto mt-2 max-w-xs text-[15px] leading-7 text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </article>
                @endforeach
            </div>
            <div class="mt-14 text-center">
                <a href="{{ route('site.confidentialite') }}" class="group inline-flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">{{ __('Lire la politique de confidentialité') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>
        </div>
    </section>

@endsection
