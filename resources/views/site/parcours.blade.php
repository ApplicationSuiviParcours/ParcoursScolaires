@extends('layouts.site')
@section('titre', __('Parcours scolaire'))
@section('description', __('Avec GEST\'PARC, le parcours de chaque élève est gardé d\'année en année : classes, moyennes, décisions de fin d\'année, livret de parcours et certificats de scolarité.'))

@php
    $etapes = [
        ['eleves', __('L\'élève arrive'), __('Un dossier avec matricule unique et ses écoles précédentes.')],
        ['notes', __('Chaque année est gardée'), __('Classe, notes, bulletins et absences, sans rien écraser.')],
        ['document', __('La fin d\'année est décidée'), __('Admis, redouble, orienté, transféré ou exclu.')],
        ['parcours', __('Le parcours se construit'), __('L\'histoire complète, du premier jour au départ.')],
    ];
    $usages = [
        ['ecole', __('La direction'), __('Voit l\'évolution d\'un élève avant un conseil de classe.')],
        ['document', __('Le secrétariat'), __('Imprime un certificat ou un livret en quelques secondes.')],
        ['utilisateurs', __('Les familles'), __('Consultent le parcours et les certificats sur le mobile.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :titre="__('L\'histoire de chaque élève, du premier jour au départ.')"
        :texte="__('GEST’PARC garde l\'année en cours, et aussi toutes celles d\'avant.')">
        <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }}">{{ __('Demander une démo') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
    </x-site.entete-page>

    {{-- Les étapes, côte à côte, reliées par une ligne --}}
    <section class="py-20 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Comment le parcours se construit.')" />
            <ol class="relative mt-16 grid gap-12 sm:grid-cols-2 lg:grid-cols-4 lg:gap-8">
                <span aria-hidden="true" class="absolute left-[12.5%] right-[12.5%] top-6 hidden h-px bg-gray-200 dark:bg-white/10 lg:block"></span>
                @foreach ($etapes as $i => [$icone, $titre, $texte])
                    <li data-reveal class="relative text-center">
                        <span class="relative mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white text-primary-600 ring-1 ring-gray-200 dark:bg-[#07090d] dark:text-primary-400 dark:ring-white/15"><x-site.icone :nom="$icone" class="h-5 w-5" /></span>
                        <p class="mt-5 text-xs font-medium text-gray-400">{{ __('Étape :n', ['n' => $i + 1]) }}</p>
                        <h3 class="mt-1 text-lg font-semibold tracking-tight">{{ $titre }}</h3>
                        <p class="mx-auto mt-2 max-w-[16rem] text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Le livret --}}
    <section class="bg-[#0b0f17] py-20 text-white lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section sombre :titre="__('Le livret de parcours.')" :texte="__('Toute la scolarité en un PDF, prêt à imprimer.')" />
            <div class="mt-14 grid items-center gap-12 lg:grid-cols-2">
                <ul data-reveal class="mx-auto grid w-full max-w-md gap-4">
                    @foreach ([['eleves', __('Identité et matricule')], ['notes', __('Classe, moyenne et rang de chaque année')], ['verifie', __('Décision de fin d\'année')], ['parcours', __('Nombre de redoublements')], ['ecole', __('Écoles fréquentées avant')], ['document', __('Logo et coordonnées de l\'école')]] as [$icone, $point])
                        <li class="flex items-center gap-3 text-white/85"><x-site.icone :nom="$icone" class="h-5 w-5 flex-shrink-0 text-primary-300" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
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
        </div>
    </section>

    {{-- À qui ça sert --}}
    <section class="py-20 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('À qui ça sert.')" />
            <div class="mt-14 grid gap-12 md:grid-cols-3">
                @foreach ($usages as [$icone, $titre, $texte])
                    <article data-reveal class="text-center">
                        <x-site.icone :nom="$icone" class="mx-auto h-7 w-7 text-primary-600 dark:text-primary-400" />
                        <h3 class="mt-4 text-lg font-semibold tracking-tight">{{ $titre }}</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <x-site.appel :titre="__('Commencez à construire le parcours de vos élèves.')" />
@endsection
