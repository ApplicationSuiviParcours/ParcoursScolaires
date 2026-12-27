@extends('layouts.site')
@section('titre', __('Fonctionnalités'))
@section('description', __('Toutes les fonctionnalités de GEST\'PARC : élèves et inscriptions, notes et bulletins, absences, emplois du temps, paiements, cours en ligne, messages, parcours scolaire et application mobile.'))

@php
    // Quatre familles ; chaque module : icône, titre, un paragraphe court.
    $familles = [
        ['scolarite', 'chapeau', __('Scolarité'), __('Les élèves, les notes et la vie de la classe.'), [
            ['eleves', __('Élèves et inscriptions'), __('Une fiche par élève avec ses parents et un matricule unique. Les réinscriptions reprennent tout d\'une année à l\'autre.')],
            ['notes', __('Notes et bulletins'), __('Saisie en tableau ou import Excel. Moyennes, coefficients et rangs sont calculés, les bulletins sont prêts à imprimer.')],
            ['absences', __('Absences'), __('L\'appel se fait en quelques clics. Les parents sont prévenus et peuvent justifier depuis l\'application.')],
            ['horloge', __('Emplois du temps'), __('Par classe et par enseignant, avec salles et horaires. Export en PDF pour l\'affichage.')],
        ]],
        ['finances', 'finances', __('Finances'), __('Chaque paiement suivi, chaque retard visible.'), [
            ['reglages', __('Frais et tranches'), __('Des frais par niveau ou par classe, payables en plusieurs tranches avec des dates limites.')],
            ['document', __('Reçus et caisse'), __('Un reçu pour chaque paiement, un journal de caisse et le total des encaissements.')],
            ['cloche', __('Retards et relances'), __('La liste des impayés en un coup d\'œil et la relance des familles par e-mail.')],
        ]],
        ['communication', 'message', __('Communication'), __('Les familles informées, même à distance.'), [
            ['cours', __('Cours en ligne'), __('Les enseignants publient leurs cours en PDF. Les élèves sont prévenus dès la mise en ligne.')],
            ['message', __('Messages'), __('Un message à une classe, aux parents, aux enseignants ou à une seule personne.')],
            ['mobile', __('Application mobile'), __('Notes, absences, paiements et cours sur le téléphone. Un parent suit tous ses enfants avec un seul compte.')],
        ]],
        ['organisation', 'ecole', __('Organisation'), __('L\'histoire de l\'élève et les règles de votre école.'), [
            ['parcours', __('Parcours scolaire'), __('Classes, moyennes et décisions de chaque année. Livret de parcours et certificats en PDF.')],
            ['reglages', __('Réglages de l\'école'), __('Trimestres ou semestres, note de passage, monnaie, logo et couleur. Chaque compte a son rôle.')],
        ]],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :titre="__('Tout pour gérer l\'école, au même endroit.')"
        :texte="__('Tous les modules partagent les mêmes données. Un élève inscrit une fois se retrouve partout.')">
        <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }}">{{ __('Demander une démo') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
    </x-site.entete-page>

    <div x-data="{ actif: '{{ $familles[0][0] }}' }">
        {{-- Raccourcis vers les familles, qui suivent la lecture --}}
        <nav aria-label="{{ __('Familles de fonctionnalités') }}" class="sticky top-20 z-30 bg-white/95 backdrop-blur dark:bg-[#07090d]/95">
            <ul class="mx-auto flex max-w-7xl justify-between overflow-x-auto px-2 sm:justify-center sm:gap-1 sm:px-6 lg:px-8">
                @foreach ($familles as [$ancre, $icone, $nom])
                    <li>
                        <a href="#{{ $ancre }}" class="relative flex items-center gap-2 whitespace-nowrap px-2 py-4 text-[13px] font-medium transition-colors sm:px-4 sm:text-sm"
                           :class="actif === '{{ $ancre }}' ? 'text-gray-950 dark:text-white' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'">
                            <x-site.icone :nom="$icone" class="hidden h-4 w-4 sm:block" />{{ $nom }}
                            <span aria-hidden="true" class="absolute inset-x-2 bottom-0 h-0.5 sm:inset-x-4 bg-primary-600 transition-opacity" :class="actif === '{{ $ancre }}' ? 'opacity-100' : 'opacity-0'"></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @foreach ($familles as $f => [$ancre, $iconeFamille, $nom, $phrase, $modules])
            <section id="{{ $ancre }}"
                     x-init="new IntersectionObserver(e => e[0].isIntersecting && (actif = '{{ $ancre }}'), { rootMargin: '-45% 0px -50% 0px' }).observe($el)"
                     class="scroll-mt-32 py-20 lg:py-24 {{ $f % 2 ? 'bg-gray-50 dark:bg-white/[0.03]' : '' }}">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <x-site.titre-section :titre="$nom" :texte="$phrase" />

                    <div class="mt-16 grid items-center gap-14 lg:grid-cols-12">
                        {{-- Modules de la famille --}}
                        <div class="grid min-w-0 gap-x-12 gap-y-12 sm:grid-cols-2 lg:col-span-7 {{ $f % 2 ? 'lg:order-2' : '' }}">
                            @foreach ($modules as [$icone, $titre, $texte])
                                <article data-reveal>
                                    <div class="flex items-start gap-3">
                                        <x-site.icone :nom="$icone" class="mt-0.5 h-6 w-6 flex-shrink-0 text-primary-600 dark:text-primary-400" />
                                        <h3 class="font-display text-xl font-medium leading-snug tracking-tight">{{ $titre }}</h3>
                                    </div>
                                    <p class="mt-4 text-[15px] leading-7 text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                                </article>
                            @endforeach
                        </div>

                        {{-- Aperçu d'écran (exemple fictif) --}}
                        <div data-reveal="fade" class="min-w-0 lg:col-span-5 {{ $f % 2 ? 'lg:order-1' : '' }}">
                            <div class="mx-auto max-w-md bg-white shadow-[0_30px_60px_-40px_rgb(15_23_42/.35)] dark:bg-gray-900">
                                @if ($ancre === 'scolarite')
                                    <div class="flex items-center gap-3 px-6 py-4">
                                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700 dark:bg-primary-500/20 dark:text-primary-200">KN</span>
                                        <div class="mr-auto"><p class="font-semibold">Kevin Ndinga</p><p class="text-xs text-gray-500 dark:text-gray-400">{{ __('5e B · Bulletin du 2e trimestre') }}</p></div>
                                    </div>
                                    <ul class="px-6 pb-2">
                                        @foreach ([['Mathématiques', '15,00'], ['Français', '12,50'], ['Anglais', '14,00'], ['SVT', '13,25']] as [$matiere, $note])
                                            <li class="flex justify-between gap-4 py-2.5 text-sm odd:bg-gray-50 dark:odd:bg-white/5 -mx-6 px-6"><span class="text-gray-600 dark:text-gray-300">{{ __($matiere) }}</span><span class="font-medium tabular-nums">{{ $note }}</span></li>
                                        @endforeach
                                    </ul>
                                    <p class="flex items-baseline justify-between gap-4 bg-primary-50 px-6 py-4 dark:bg-primary-500/10"><span class="font-medium">{{ __('Moyenne · Rang') }}</span><span class="font-display text-xl font-semibold tabular-nums">13,69 · 4e</span></p>
                                @elseif ($ancre === 'finances')
                                    <div class="px-6 py-5">
                                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ __('Reçu de paiement') }}</p>
                                        <p class="mt-1 font-semibold">{{ __('Tranche 2 · Frais de scolarité') }}</p>
                                        <p class="mt-4 font-display text-3xl font-semibold tabular-nums">45 000 <span class="text-base font-medium text-gray-500">FCFA</span></p>
                                    </div>
                                    <ul class="px-6 pb-4 text-sm">
                                        @foreach ([[__('Tranche 1'), __('Payée'), 'text-emerald-600 dark:text-emerald-400'], [__('Tranche 2'), __('Payée'), 'text-emerald-600 dark:text-emerald-400'], [__('Tranche 3'), __('Avant le 15 mars'), 'text-amber-600 dark:text-amber-400']] as [$tranche, $etat, $ton])
                                            <li class="flex justify-between gap-4 py-2"><span class="text-gray-600 dark:text-gray-300">{{ $tranche }}</span><span class="font-medium {{ $ton }}">{{ $etat }}</span></li>
                                        @endforeach
                                    </ul>
                                    <div class="bg-gray-50 px-6 py-4 dark:bg-white/5">
                                        <div class="flex justify-between text-sm"><span class="font-medium">{{ __('Payé') }}</span><span class="tabular-nums text-gray-600 dark:text-gray-300">90 000 / 135 000</span></div>
                                        <div class="mt-2 h-1.5 bg-gray-200 dark:bg-white/10"><div class="h-full w-2/3 bg-primary-600"></div></div>
                                    </div>
                                @elseif ($ancre === 'communication')
                                    <div class="space-y-3 bg-gray-50 p-5 dark:bg-white/5">
                                        @foreach ([['cours', __('Nouveau cours'), __('Mathématiques : chapitre 4, les fractions'), __('il y a 5 min')], ['absences', __('Absence signalée'), __('Kevin était absent ce matin à 8 h'), __('il y a 2 h')], ['message', __('Message de l\'école'), __('Réunion des parents samedi à 10 h'), __('hier')]] as [$icone, $titre, $texte, $quand])
                                            <div class="flex gap-3 bg-white p-4 shadow-sm dark:bg-gray-900">
                                                <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone :nom="$icone" class="h-4 w-4" /></span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="flex justify-between gap-2 text-sm font-semibold">{{ $titre }} <span class="whitespace-nowrap text-xs font-normal text-gray-400">{{ $quand }}</span></p>
                                                    <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="px-6 py-5">
                                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ __('Livret de parcours') }}</p>
                                        <p class="mt-1 font-semibold">Kevin Ndinga</p>
                                    </div>
                                    <ol class="px-6 pb-6">
                                        @foreach ([['6e', '2023', '12,10', __('Admis')], ['5e', '2024', '13,40', __('Admis')], ['4e', '2025', '—', __('En cours')]] as [$classe, $annee, $moyenne, $decision])
                                            <li class="flex items-center gap-4 py-2.5 text-sm">
                                                <span class="h-2.5 w-2.5 flex-shrink-0 rounded-full {{ $moyenne === '—' ? 'bg-amber-500' : 'bg-primary-600' }}"></span>
                                                <span class="w-10 font-semibold">{{ $classe }}</span>
                                                <span class="text-gray-500 dark:text-gray-400">{{ $annee }}</span>
                                                <span class="ml-auto tabular-nums">{{ $moyenne }}</span>
                                                <span class="w-20 text-right font-medium {{ $moyenne === '—' ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $decision }}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                    <p class="flex items-center gap-2 bg-gray-50 px-6 py-4 text-sm font-medium dark:bg-white/5"><x-site.icone nom="export" class="h-4 w-4 text-primary-600 dark:text-primary-400" />{{ __('Télécharger le livret en PDF') }}</p>
                                @endif
                            </div>
                            <p class="mx-auto mt-3 max-w-md text-right text-[11px] text-gray-400">{{ __('Exemple fictif') }}</p>
                        </div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

@endsection
