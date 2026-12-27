@extends('layouts.site')
@section('titre', __('Fonctionnalités'))
@section('description', __('Toutes les fonctionnalités de GEST\'PARC : élèves et inscriptions, notes et bulletins, absences, emplois du temps, paiements, cours en ligne, messages, parcours scolaire et application mobile.'))

@php
    $modules = [
        ['eleves', 'eleves', __('Élèves et inscriptions'), __('Un dossier complet pour chaque élève, créé une seule fois.'), [
            __('Fiche élève avec photo, identité, contacts et parents'),
            __('Matricule unique attribué automatiquement'),
            __('Inscriptions et réinscriptions d\'une année à l\'autre'),
            __('Comptes des parents créés avec un mot de passe provisoire'),
            __('Listes de classe et fiches élèves en PDF ou Excel'),
        ]],
        ['notes', 'notes', __('Notes et bulletins'), __('De la saisie des notes au bulletin imprimé, sans recopier.'), [
            __('Évaluations par classe et par matière : devoir, contrôle, interrogation, examen…'),
            __('Saisie rapide en tableau ou import d\'un fichier Excel'),
            __('Moyennes par matière avec coefficients, moyenne générale et rang'),
            __('Bulletins par trimestre ou par semestre, prêts à imprimer'),
            __('Relevés de notes et tableau d\'honneur'),
        ]],
        ['absences', 'absences', __('Absences et présences'), __('Savoir qui est là, et prévenir les familles.'), [
            __('Appel rapide par classe, par l\'enseignant ou par l\'administration'),
            __('Justification d\'une absence par les parents depuis l\'application'),
            __('Historique des absences par élève et par classe'),
        ]],
        ['horloge', 'emploi', __('Emplois du temps'), __('Qui enseigne quoi, où et quand.'), [
            __('Emploi du temps par classe et par enseignant'),
            __('Salles, horaires et matières'),
            __('Consultable par les enseignants, les élèves et les parents'),
            __('Export en PDF pour l\'affichage'),
        ]],
        ['finances', 'finances', __('Paiements et frais de scolarité'), __('Chaque franc encaissé est suivi, chaque retard est visible.'), [
            __('Types de frais et tarifs pour toute l\'école, un niveau ou une classe'),
            __('Paiement en plusieurs tranches avec dates limites'),
            __('Reçu pour chaque paiement'),
            __('Liste des retards et relance des familles par e-mail'),
            __('Journal de caisse exportable, tableau de bord des encaissements'),
            __('Bulletin ou réinscription bloqués en cas d\'impayé, si l\'école le décide'),
        ]],
        ['cours', 'cours', __('Cours en ligne'), __('Les cours restent accessibles même quand l\'élève est absent.'), [
            __('Les enseignants publient leurs cours en PDF, par chapitre'),
            __('Publication tout de suite ou à une date choisie'),
            __('Les élèves et les parents sont prévenus dans l\'application'),
            __('L\'enseignant voit quels élèves ont ouvert le cours'),
        ]],
        ['message', 'messages', __('Messages et notifications'), __('Informer les bonnes personnes en quelques secondes.'), [
            __('Messages à tous les parents, à tous les enseignants, à une classe ou à une personne'),
            __('Notifications dans l\'application mobile'),
            __('Historique des messages envoyés'),
        ]],
        ['parcours', 'parcours', __('Parcours scolaire'), __('L\'histoire de l\'élève, gardée d\'année en année.'), [
            __('Décisions de fin d\'année : admis, redouble, orienté, transféré, exclu'),
            __('Livret de parcours et certificats de scolarité en PDF'),
            __('Écoles fréquentées avant l\'arrivée de l\'élève'),
        ]],
        ['mobile', 'mobile', __('Application mobile'), __('Pour les élèves, les parents et les enseignants.'), [
            __('Notes, bulletins, absences et emploi du temps'),
            __('Situation des paiements et reçus'),
            __('Cours, parcours et certificats'),
            __('Un parent retrouve tous ses enfants dans le même compte'),
        ]],
        ['reglages', 'reglages', __('Réglages de l\'école'), __('GEST\'PARC suit votre organisation.'), [
            __('Trimestres ou semestres, note maximale et note de passage'),
            __('Monnaie, logo, couleur et coordonnées de l\'école'),
            __('Comptes du personnel : administrateurs, comptables, enseignants'),
            __('Journal des actions : qui a fait quoi, et quand'),
        ]],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :surtitre="__('Fonctionnalités')" :titre="__('Tout pour gérer l\'école, au même endroit.')"
        :texte="__('Les modules de GEST\'PARC partagent les mêmes données. Un élève inscrit une fois se retrouve dans les classes, les notes, les absences, les paiements et son parcours.')">
        <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }}">{{ __('Demander une démo') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
    </x-site.entete-page>

    <div x-data="{ actif: '{{ $modules[0][1] }}' }" class="mx-auto grid max-w-7xl gap-12 px-4 py-20 sm:px-6 lg:grid-cols-[15rem_1fr] lg:px-8">
        {{-- Sommaire qui suit la lecture --}}
        <nav aria-label="{{ __('Modules') }}" class="hidden lg:block">
            <ol class="sticky top-28 space-y-1 border-l border-gray-200 text-sm dark:border-white/10">
                @foreach ($modules as $i => [, $ancre, $titre])
                    <li><a href="#{{ $ancre }}" class="-ml-px block border-l-2 py-1.5 pl-4 transition-colors"
                           :class="actif === '{{ $ancre }}' ? 'border-primary-600 font-semibold text-gray-950 dark:text-white' : 'border-transparent text-gray-500 hover:text-gray-900 dark:hover:text-gray-200'">{{ $titre }}</a></li>
                @endforeach
            </ol>
        </nav>

        <div class="divide-y divide-gray-200 border-y border-gray-200 dark:divide-white/10 dark:border-white/10">
            @foreach ($modules as $i => [$icone, $ancre, $titre, $resume, $points])
                <section id="{{ $ancre }}"
                         x-init="new IntersectionObserver(e => e[0].isIntersecting && (actif = '{{ $ancre }}'), { rootMargin: '-45% 0px -50% 0px' }).observe($el)"
                         class="grid scroll-mt-28 gap-8 py-14 md:grid-cols-[1fr_1.3fr]">
                    <div>
                        <div data-reveal class="flex items-center gap-4">
                            <span class="text-sm font-medium tabular-nums text-gray-400">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="flex h-11 w-11 items-center justify-center bg-primary-600 text-white"><x-site.icone :nom="$icone" /></span>
                        </div>
                        <h2 data-split class="mt-6 text-3xl font-semibold leading-[1.05] tracking-tight sm:text-4xl">{{ $titre }}</h2>
                        <p data-reveal class="mt-4 text-gray-600 dark:text-gray-300">{{ $resume }}</p>
                    </div>
                    <ul data-stagger="80" class="grid content-start gap-px bg-gray-200 dark:bg-white/10 sm:grid-cols-2">
                        @foreach ($points as $point)
                            <li data-reveal data-spotlight class="flex gap-3 bg-white p-5 text-sm dark:bg-[#07090d]"><x-site.icone nom="coche" class="mt-0.5 h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>

    <x-site.appel />
@endsection
