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
    <x-site.entete-page :surtitre="__('Fonctionnalités')" :titre="__('Tout pour gérer l\'école, au même endroit')"
        :texte="__('Les modules de GEST\'PARC partagent les mêmes données. Un élève inscrit une fois se retrouve dans les classes, les notes, les absences, les paiements et son parcours.')">
        <a href="{{ route('site.demo') }}" class="{{ \App\Support\Ui::bouton('principal') }}">{{ __('Demander une démo') }}</a>
    </x-site.entete-page>

    {{-- Sommaire --}}
    <nav class="sticky top-16 z-30 border-b border-gray-100 bg-white/90 backdrop-blur dark:border-white/10 dark:bg-[#0a0d12]/90" aria-label="{{ __('Modules') }}">
        <div class="mx-auto flex max-w-6xl gap-2 overflow-x-auto px-4 py-3 sm:px-6">
            @foreach ($modules as [, $ancre, $titre])
                <a href="#{{ $ancre }}" class="flex-shrink-0 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 hover:border-primary-300 hover:text-primary-700 dark:border-white/10 dark:text-gray-300 dark:hover:text-primary-300">{{ $titre }}</a>
            @endforeach
        </div>
    </nav>

    <div class="mx-auto max-w-6xl space-y-4 px-4 py-16 sm:px-6">
        @foreach ($modules as [$icone, $ancre, $titre, $resume, $points])
            <section id="{{ $ancre }}" class="scroll-mt-32 grid gap-6 rounded-2xl border border-gray-200 p-6 dark:border-white/10 sm:p-8 lg:grid-cols-[1fr_1.4fr]">
                <div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone :nom="$icone" /></span>
                    <h2 class="mt-4 text-2xl font-bold tracking-tight">{{ $titre }}</h2>
                    <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $resume }}</p>
                </div>
                <ul class="grid content-start gap-3 sm:grid-cols-2">
                    @foreach ($points as $point)
                        <li class="flex gap-3 text-sm"><x-site.icone nom="coche" class="mt-0.5 h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>

    <x-site.appel />
@endsection
