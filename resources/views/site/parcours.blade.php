@extends('layouts.site')
@section('titre', __('Parcours scolaire'))
@section('description', __('Avec GEST\'PARC, le parcours de chaque élève est gardé d\'année en année : classes, moyennes, décisions de fin d\'année, livret de parcours et certificats de scolarité.'))

@php
    $etapes = [
        ['eleves', __('L\'élève arrive'), __('Son dossier est créé avec un matricule unique. Les écoles qu\'il a fréquentées avant sont notées, avec leurs classes et leurs résultats.')],
        ['notes', __('Chaque année est enregistrée'), __('Sa classe, ses notes, ses bulletins et ses absences restent rattachés à l\'année scolaire, sans jamais être écrasés par l\'année suivante.')],
        ['document', __('La fin d\'année est décidée'), __('L\'école enregistre la décision : admis, redouble, orienté, transféré ou exclu. Elle prépare la réinscription de l\'année suivante.')],
        ['parcours', __('Le parcours se construit'), __('Année après année, GEST\'PARC assemble l\'histoire complète de l\'élève, du premier jour jusqu\'à son départ.')],
    ];
    $usages = [
        ['ecole', __('Pour la direction'), __('Voir en un coup d\'œil les redoublements, les moyennes de chaque année et l\'évolution d\'un élève avant un conseil de classe ou une décision d\'orientation.')],
        ['document', __('Pour le secrétariat'), __('Imprimer un certificat de scolarité ou un livret de parcours en quelques secondes, sans fouiller les archives.')],
        ['utilisateurs', __('Pour les familles'), __('Consulter le parcours de l\'enfant et télécharger ses certificats directement dans l\'application mobile.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :surtitre="__('Parcours scolaire')" :titre="__('L\'histoire de chaque élève, du premier jour au départ')"
        :texte="__('La plupart des logiciels gèrent l\'année en cours. GEST\'PARC garde aussi tout ce qui s\'est passé avant : c\'est ce qui permet de suivre un élève, et pas seulement de le noter.')">
        <a href="{{ route('site.demo') }}" class="{{ \App\Support\Ui::bouton('principal') }}">{{ __('Demander une démo') }}</a>
    </x-site.entete-page>

    {{-- Comment le parcours se construit --}}
    <section class="py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 class="text-3xl font-bold tracking-tight">{{ __('Comment le parcours se construit') }}</h2>
            <ol class="mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                @foreach ($etapes as $i => [$icone, $titre, $texte])
                    <li class="relative rounded-2xl border border-gray-200 p-6 dark:border-white/10">
                        <div class="flex items-center justify-between">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone :nom="$icone" /></span>
                            <span class="text-3xl font-bold text-gray-200 dark:text-white/10">{{ $i + 1 }}</span>
                        </div>
                        <h3 class="mt-4 font-semibold">{{ $titre }}</h3>
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Ce que contient le livret --}}
    <section class="border-y border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2">
            <div>
                <h2 class="text-3xl font-bold tracking-tight">{{ __('Le livret de parcours') }}</h2>
                <p class="mt-4 text-gray-600 dark:text-gray-300">{{ __('Un document PDF qui résume toute la scolarité de l\'élève dans votre école, prêt à imprimer ou à remettre à la famille.') }}</p>
                <ul class="mt-6 space-y-3 text-sm">
                    @foreach ([__('Identité de l\'élève et matricule'), __('Chaque année : classe, moyenne générale et rang'), __('Décision de fin d\'année'), __('Nombre de redoublements'), __('Écoles fréquentées avant l\'arrivée'), __('Logo et coordonnées de votre école')] as $point)
                        <li class="flex gap-3"><x-site.icone nom="coche" class="mt-0.5 h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div aria-hidden="true" class="mx-auto w-full max-w-md rounded-lg border border-gray-200 bg-white p-8 shadow-xl shadow-primary-900/5 dark:border-white/10 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-white/10">
                    <div class="h-10 w-10 rounded-lg bg-primary-600"></div>
                    <div class="text-right">
                        <p class="text-sm font-bold">{{ __('Livret de parcours') }}</p>
                        <p class="text-xs text-gray-400">{{ __('Exemple fictif') }}</p>
                    </div>
                </div>
                <div class="mt-5 space-y-2">
                    <div class="h-3 w-2/3 rounded bg-gray-200 dark:bg-white/10"></div>
                    <div class="h-3 w-1/2 rounded bg-gray-100 dark:bg-white/5"></div>
                </div>
                <div class="mt-6 overflow-hidden rounded-md border border-gray-100 text-xs dark:border-white/10">
                    @foreach ([['2022-2023', '6e', '12,40', __('Admis')], ['2023-2024', '5e', '13,15', __('Admis')], ['2024-2025', '4e', '11,80', __('Admis')]] as $i => [$annee, $classe, $moyenne, $decision])
                        <div class="grid grid-cols-4 gap-2 px-3 py-2.5 {{ $i % 2 ? 'bg-gray-50 dark:bg-white/[0.03]' : '' }}">
                            <span class="text-gray-500">{{ $annee }}</span><span>{{ $classe }}</span><span class="font-semibold">{{ $moyenne }}</span><span class="text-green-700 dark:text-green-400">{{ $decision }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- À qui ça sert --}}
    <section class="py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 class="text-3xl font-bold tracking-tight">{{ __('À qui ça sert') }}</h2>
            <div class="mt-10 grid gap-4 md:grid-cols-3">
                @foreach ($usages as [$icone, $titre, $texte])
                    <div class="rounded-2xl border border-gray-200 p-6 dark:border-white/10">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone :nom="$icone" class="h-5 w-5" /></span>
                        <h3 class="mt-4 text-lg font-semibold">{{ $titre }}</h3>
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <x-site.appel :titre="__('Commencez à construire le parcours de vos élèves')" />
@endsection
