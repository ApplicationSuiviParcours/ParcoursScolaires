@extends('layouts.site')
@section('titre', __('Parcours scolaire'))
@section('description', __('Avec GEST\'PARC, le parcours de chaque élève est gardé d\'année en année : classes, moyennes, décisions de fin d\'année, livret de parcours et certificats de scolarité.'))

@php
    $etapes = [
        ['eleves', __('L\'élève arrive'), __('Son dossier est créé avec un matricule unique. Les écoles qu\'il a fréquentées avant sont notées, avec leurs classes et leurs résultats.')],
        ['notes', __('Chaque année est enregistrée'), __('Sa classe, ses notes, ses bulletins et ses absences restent rattachés à l\'année scolaire, sans jamais être écrasés par l\'année suivante.')],
        ['document', __('La fin d\'année est décidée'), __('L\'école enregistre la décision : admis, redouble, orienté, transféré ou exclu. Elle prépare la réinscription de l\'année suivante.')],
        ['parcours', __('Le parcours se construit'), __('Année après année, GEST’PARC assemble l\'histoire complète de l\'élève, du premier jour jusqu\'à son départ.')],
    ];
    $usages = [
        ['ecole', __('Pour la direction'), __('Voir en un coup d\'œil les redoublements, les moyennes de chaque année et l\'évolution d\'un élève avant un conseil de classe ou une décision d\'orientation.')],
        ['document', __('Pour le secrétariat'), __('Imprimer un certificat de scolarité ou un livret de parcours en quelques secondes, sans fouiller les archives.')],
        ['utilisateurs', __('Pour les familles'), __('Consulter le parcours de l\'enfant et télécharger ses certificats directement dans l\'application mobile.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :titre="__('L\'histoire de chaque élève, du premier jour au départ.')"
        :texte="__('La plupart des logiciels gèrent l\'année en cours. GEST’PARC garde aussi tout ce qui s\'est passé avant : c\'est ce qui permet de suivre un élève, et pas seulement de le noter.')">
        <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }}">{{ __('Demander une démo') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
    </x-site.entete-page>

    {{-- Les étapes, reliées par une ligne qui se remplit au défilement --}}
    <section class="py-20 lg:py-24">
        <div class="mx-auto grid max-w-7xl gap-14 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <h2 data-reveal class="{{ \App\Support\Site::TITRE }} lg:sticky lg:top-32 lg:self-start">{{ __('Comment le parcours se construit.') }}</h2>
            <ol data-scroll class="relative space-y-12 pl-16">
                <span aria-hidden="true" class="absolute bottom-0 left-5 top-0 w-px bg-gray-200 dark:bg-white/10"></span>
                <span aria-hidden="true" class="ligne-parcours absolute bottom-0 left-5 top-0 w-px bg-primary-600"></span>
                @foreach ($etapes as $i => [$icone, $titre, $texte])
                    <li data-reveal class="relative">
                        <span class="absolute -left-16 top-0 flex h-10 w-10 items-center justify-center bg-gray-950 text-white dark:bg-white dark:text-gray-950"><x-site.icone :nom="$icone" class="h-5 w-5" /></span>
                        <p class="text-sm font-medium text-gray-400">{{ __('Étape :n', ['n' => $i + 1]) }}</p>
                        <h3 class="mt-1 text-xl font-semibold tracking-tight">{{ $titre }}</h3>
                        <p class="mt-3 leading-relaxed text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Le livret --}}
    <section class="bg-[#0b0f17] py-20 text-white lg:py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-14 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <h2 data-reveal class="{{ \App\Support\Site::TITRE }}">{{ __('Le livret de parcours.') }}</h2>
                <p data-reveal class="mt-5 max-w-lg text-lg leading-relaxed text-white/70">{{ __('Un document PDF qui résume toute la scolarité de l\'élève, prêt à imprimer ou à remettre à la famille.') }}</p>
                <ul data-reveal class="mt-8 grid gap-3 sm:grid-cols-2">
                    @foreach ([__('Identité de l\'élève et matricule'), __('Chaque année : classe, moyenne et rang'), __('Décision de fin d\'année'), __('Nombre de redoublements'), __('Écoles fréquentées avant l\'arrivée'), __('Logo et coordonnées de votre école')] as $point)
                        <li class="flex gap-2.5 text-sm text-white/85"><x-site.icone nom="coche" class="mt-0.5 h-4 w-4 flex-shrink-0 text-primary-300" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
            </div>
            {{-- Aperçu du livret (exemple fictif) --}}
            <div aria-hidden="true" data-reveal class="mx-auto w-full max-w-md bg-white p-7 text-gray-900">
                <div class="flex items-start justify-between border-b border-gray-200 pb-4">
                    <div><p class="text-xs font-semibold uppercase text-gray-500">{{ __('Lycée Les Palmiers') }}</p><p class="mt-1 font-display text-lg font-semibold">{{ __('Livret de parcours') }}</p></div>
                    <span class="text-xs text-gray-400">{{ __('Exemple fictif') }}</span>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-xs text-gray-500">{{ __('Élève') }}</dt><dd class="font-medium">Awa Mbemba</dd></div>
                    <div><dt class="text-xs text-gray-500">{{ __('Matricule') }}</dt><dd class="font-medium tabular-nums">LP-2022-0147</dd></div>
                </dl>
                <table class="mt-5 w-full text-sm">
                    <thead><tr class="border-b border-gray-200 text-left text-xs text-gray-500"><th class="py-2 font-medium">{{ __('Année') }}</th><th class="py-2 font-medium">{{ __('Classe') }}</th><th class="py-2 text-right font-medium">{{ __('Moyenne') }}</th><th class="py-2 text-right font-medium">{{ __('Décision') }}</th></tr></thead>
                    <tbody>
                        @foreach ([['2022-2023', '6e', '12,40', __('Admis')], ['2023-2024', '5e', '13,15', __('Admis')], ['2024-2025', '4e', '11,80', __('Admis')]] as [$annee, $classe, $moyenne, $decision])
                            <tr class="border-b border-gray-100"><td class="py-2 tabular-nums text-gray-500">{{ $annee }}</td><td class="py-2">{{ $classe }}</td><td class="py-2 text-right font-medium tabular-nums">{{ $moyenne }}</td><td class="py-2 text-right text-green-700">{{ $decision }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-4 text-xs text-gray-500">{{ __('Redoublements : 0') }}</p>
            </div>
        </div>
    </section>

    {{-- À qui ça sert --}}
    <section class="py-20 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 data-reveal class="{{ \App\Support\Site::TITRE }}">{{ __('À qui ça sert.') }}</h2>
            <div class="mt-12 grid gap-10 md:grid-cols-3">
                @foreach ($usages as [$icone, $titre, $texte])
                    <article data-reveal class="border-t border-gray-200 pt-6 dark:border-white/10">
                        <x-site.icone :nom="$icone" class="h-6 w-6 text-primary-600 dark:text-primary-400" />
                        <h3 class="mt-4 text-xl font-semibold tracking-tight">{{ $titre }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <x-site.appel :titre="__('Commencez à construire le parcours de vos élèves.')" />
@endsection
