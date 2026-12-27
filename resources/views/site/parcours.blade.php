@extends('layouts.site')
@section('titre', __('Parcours scolaire'))
@section('description', __('Avec GEST\'PARC, le parcours de chaque élève est gardé d\'année en année : classes, moyennes, décisions de fin d\'année, livret de parcours et certificats de scolarité.'))

@php
    $etapes = [
        ['eleves', __('L\'élève arrive'), __('Un dossier avec un matricule unique et ses écoles précédentes.')],
        ['notes', __('Chaque année est gardée'), __('Classe, notes, bulletins et absences, sans rien écraser.')],
        ['verifie', __('La fin d\'année est décidée'), __('Admis, redouble, orienté, transféré ou exclu.')],
        ['parcours', __('Le parcours se construit'), __('L\'histoire complète, du premier jour au départ.')],
    ];

    // Livret d'exemple (fictif) : une année redoublée pour montrer l'intérêt du parcours
    $annees = [
        ['2021-2022', '6e', 12.40, __('Admise'), 'admis'],
        ['2022-2023', '5e', 9.20, __('Redouble'), 'redouble'],
        ['2023-2024', '5e', 11.80, __('Admise'), 'admis'],
        ['2024-2025', '4e', 13.15, __('Admise'), 'admis'],
    ];
    // Courbe : moyennes entre 6 et 16 sur 120 px de haut
    $y = fn ($m) => round(10 + (16 - $m) / 10 * 100, 1);
    $x = fn ($i) => 20 + $i * 260 / (count($annees) - 1);
    $points = collect($annees)->map(fn ($a, $i) => $x($i) . ',' . $y($a[2]))->implode(' ');
    $virgule = fn ($m) => number_format($m, 2, ',', ' ');
@endphp

@section('contenu')
    <x-site.entete-page :titre="__('L\'histoire de chaque élève, du premier jour au départ.')"
        :texte="__('GEST’PARC garde l\'année en cours, et aussi toutes celles d\'avant.')">
        <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }}">{{ __('Demander une démo') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
    </x-site.entete-page>

    {{-- Les étapes, sur une frise --}}
    <section class="py-20 lg:py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Comment le parcours se construit')" />
            <ol class="relative mt-16 grid gap-14 sm:grid-cols-2 lg:grid-cols-4 lg:gap-10">
                <span aria-hidden="true" class="absolute left-[12.5%] right-[12.5%] top-8 hidden h-0.5 bg-gradient-to-r from-[#2C4E9A] via-[#713F7E] to-[#F2BA22] opacity-60 lg:block"></span>
                @foreach ($etapes as [$icone, $titre, $texte])
                    <li data-reveal class="relative text-center">
                        <span class="relative mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-primary-600 text-white shadow-[0_12px_30px_-12px_rgb(15_23_42/.5)] ring-8 ring-white dark:bg-primary-500 dark:ring-[#07090d]"><x-site.icone :nom="$icone" class="h-7 w-7" /></span>
                        <h3 class="mt-7 font-display text-xl font-medium tracking-tight">{{ $titre }}</h3>
                        <p class="mx-auto mt-3 max-w-[16rem] text-[15px] leading-7 text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Le livret --}}
    <section class="bg-[#0b0f17] py-20 text-white lg:py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section sombre :titre="__('Le livret de parcours')" :texte="__('Toute la scolarité en un PDF, prêt à imprimer.')" />
            <div class="mt-16 grid items-center gap-14 lg:grid-cols-12">
                <ul data-reveal class="mx-auto grid w-full max-w-md gap-5 lg:col-span-5">
                    @foreach ([['eleves', __('Identité et matricule')], ['notes', __('Classe, moyenne et décision de chaque année')], ['parcours', __('Courbe des moyennes')], ['absences', __('Nombre de redoublements')], ['ecole', __('Écoles fréquentées avant')], ['document', __('Logo et coordonnées de l\'école')]] as [$icone, $point])
                        <li class="flex items-center gap-4 text-white/85"><x-site.icone :nom="$icone" class="h-6 w-6 flex-shrink-0 text-[#F2BA22]" /><span class="text-[17px]">{{ $point }}</span></li>
                    @endforeach
                </ul>

                {{-- Aperçu du livret (exemple fictif) --}}
                <div aria-hidden="true" data-reveal class="mx-auto w-full min-w-0 max-w-xl bg-[#ffffff] p-6 text-[#111827] sm:p-8 lg:col-span-7">
                    <div class="flex items-start justify-between gap-4">
                        <div><p class="text-xs font-semibold uppercase tracking-wider text-[#6b7280]">{{ __('Lycée Les Palmiers') }}</p><p class="mt-1 font-display text-xl font-semibold">{{ __('Livret de parcours') }}</p></div>
                        <span class="text-[11px] text-[#9ca3af]">{{ __('Exemple fictif') }}</span>
                    </div>
                    <dl class="mt-5 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs text-[#6b7280]">{{ __('Élève') }}</dt><dd class="font-medium">Awa Mbemba</dd></div>
                        <div><dt class="text-xs text-[#6b7280]">{{ __('Matricule') }}</dt><dd class="font-medium tabular-nums">LP-2021-0147</dd></div>
                        <div><dt class="text-xs text-[#6b7280]">{{ __('Redoublements') }}</dt><dd class="font-medium">1</dd></div>
                    </dl>

                    {{-- Courbe des moyennes, ligne de passage à 10 --}}
                    <div class="mt-6 bg-[#f9fafb] px-3 pb-2 pt-4">
                        <svg viewBox="0 0 300 124" class="h-auto w-full">
                            <line x1="10" x2="290" y1="{{ $y(10) }}" y2="{{ $y(10) }}" stroke="#9ca3af" stroke-width="1" stroke-dasharray="4 4" />
                            <text x="290" y="{{ $y(10) - 5 }}" text-anchor="end" font-size="7.5" fill="#6b7280">{{ __('Passage 10') }}</text>
                            <polyline points="{{ $points }}" fill="none" stroke="#2C4E9A" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
                            @foreach ($annees as $i => [, $classe, $moyenne, , $etat])
                                <circle cx="{{ $x($i) }}" cy="{{ $y($moyenne) }}" r="4.5" fill="{{ $etat === 'redouble' ? '#d97706' : '#2C4E9A' }}" stroke="#fff" stroke-width="2" />
                                <text x="{{ $x($i) }}" y="121" text-anchor="middle" font-size="8" font-weight="600" fill="#374151">{{ $classe }}</text>
                            @endforeach
                        </svg>
                    </div>

                    <table class="mt-4 w-full text-sm">
                        <thead><tr class="text-left text-xs text-[#6b7280]"><th class="px-2 py-2 font-medium">{{ __('Année') }}</th><th class="px-2 py-2 font-medium">{{ __('Classe') }}</th><th class="px-2 py-2 text-right font-medium">{{ __('Moyenne') }}</th><th class="px-2 py-2 text-right font-medium">{{ __('Décision') }}</th></tr></thead>
                        <tbody>
                            @foreach ($annees as [$annee, $classe, $moyenne, $decision, $etat])
                                <tr class="odd:bg-[#f9fafb]"><td class="px-2 py-2 tabular-nums text-[#6b7280]">{{ $annee }}</td><td class="px-2 py-2">{{ $classe }}</td><td class="px-2 py-2 text-right font-medium tabular-nums">{{ $virgule($moyenne) }}</td><td class="px-2 py-2 text-right font-medium {{ $etat === 'redouble' ? 'text-[#d97706]' : 'text-[#15803d]' }}">{{ $decision }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- Les documents : certificat et parcours sur le téléphone --}}
    <section class="py-20 lg:py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Des documents prêts en un clic')" :texte="__('Le secrétariat imprime, les familles consultent sur leur téléphone.')" />

            <div class="mt-16 grid gap-14 lg:grid-cols-2 lg:gap-10">
                {{-- Certificat de scolarité --}}
                <div data-reveal class="min-w-0">
                    <div class="flex h-[460px] items-center justify-center bg-[#f9fafb] px-6 dark:bg-white/[0.03] sm:h-[520px]">
                        <div aria-hidden="true" class="w-full max-w-sm bg-[#ffffff] p-8 text-[#111827] shadow-[0_30px_60px_-35px_rgb(15_23_42/.45)]">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-xs font-semibold uppercase tracking-wider text-[#6b7280]">{{ __('Lycée Les Palmiers') }}</p>
                                <span class="text-[11px] text-[#9ca3af]">{{ __('Exemple fictif') }}</span>
                            </div>
                            <p class="mt-8 text-center font-display text-xl font-semibold">{{ __('Certificat de scolarité') }}</p>
                            <p class="mt-6 text-sm leading-7 text-[#374151]">{{ __('Le chef d\'établissement certifie que l\'élève Awa Mbemba, matricule LP-2021-0147, est inscrite en classe de 4e pour l\'année scolaire 2024-2025.') }}</p>
                            <div class="mt-10 flex items-end justify-between text-xs text-[#6b7280]">
                                <span>{{ __('Fait le 12 septembre 2024') }}</span>
                                <span class="text-right">{{ __('Signature et cachet') }}<span class="mt-2 block h-8 w-24 bg-[#f9fafb]"></span></span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-8 flex items-start gap-3">
                        <x-site.icone nom="document" class="mt-0.5 h-6 w-6 flex-shrink-0 text-primary-600 dark:text-primary-400" />
                        <div>
                            <h3 class="font-display text-xl font-medium tracking-tight">{{ __('Pour le secrétariat') }}</h3>
                            <p class="mt-2 text-[15px] leading-7 text-gray-600 dark:text-gray-400">{{ __('Certificat de scolarité ou livret complet, imprimé en quelques secondes avec le logo de l\'école.') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Parcours dans l'application du parent --}}
                <div data-reveal class="min-w-0">
                    <div aria-hidden="true" class="flex h-[460px] justify-center overflow-hidden bg-primary-50 px-6 pt-12 dark:bg-primary-500/10 sm:h-[520px]">
                        <div class="w-[260px] flex-shrink-0">
                            <x-site.telephone>
                                <div class="text-[#0F172A] dark:text-[#F8FAFC]">
                                    <div class="bg-gradient-to-br from-[#4F46E5] to-[#7471C9] px-4 pb-5 pt-10 text-white">
                                        <p class="text-[10px] text-white/80">Awa Mbemba · 4e</p>
                                        <p class="mt-1 text-[20px] font-bold leading-tight tracking-tight">{{ __('Parcours scolaire') }}</p>
                                    </div>
                                    <div class="space-y-2.5 px-4 pb-24 pt-4">
                                        @foreach (array_reverse($annees) as [$annee, $classe, $moyenne, $decision, $etat])
                                            <div class="flex items-center gap-3 rounded-[16px] bg-white p-3 shadow-[0_10px_22px_-16px_rgb(15_23_42/.3)] dark:bg-[#1E293B]">
                                                <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-[#EEF2FF] text-[11px] font-bold text-[#4F46E5] dark:bg-[#4F46E5]/20 dark:text-[#A5B4FC]">{{ $classe }}</span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-[11px] font-bold">{{ $annee }}</p>
                                                    <p class="text-[10px] text-gray-500 dark:text-gray-400">{{ $virgule($moyenne) }} / 20</p>
                                                </div>
                                                <span class="rounded-full px-2 py-0.5 text-[9px] font-bold {{ $etat === 'redouble' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $decision }}</span>
                                            </div>
                                        @endforeach
                                        <div class="flex items-center justify-center gap-1.5 rounded-[16px] bg-[#4F46E5] p-3 text-[11px] font-bold text-white"><x-site.icone nom="export" class="h-3.5 w-3.5" />{{ __('Certificat de scolarité') }}</div>
                                    </div>
                                </div>
                            </x-site.telephone>
                        </div>
                    </div>
                    <div class="mt-8 flex items-start gap-3">
                        <x-site.icone nom="mobile" class="mt-0.5 h-6 w-6 flex-shrink-0 text-primary-600 dark:text-primary-400" />
                        <div>
                            <h3 class="font-display text-xl font-medium tracking-tight">{{ __('Pour les familles') }}</h3>
                            <p class="mt-2 text-[15px] leading-7 text-gray-600 dark:text-gray-400">{{ __('Les parents voient le parcours de leur enfant et téléchargent ses certificats depuis l\'application.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
