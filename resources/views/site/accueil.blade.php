@extends('layouts.site')
@section('description', __('GEST\'PARC réunit la gestion de l\'école et le suivi du parcours de chaque élève : inscriptions, notes, bulletins, absences, emplois du temps, paiements et application mobile pour les familles.'))

@php
    $B = \App\Support\Site::BOUTON;
    $BC = \App\Support\Site::BOUTON_CONTOUR;
    // Titres de section : une seule taille pour toute la page
    $H2 = \App\Support\Site::TITRE;
    // Pastille d'icône : carré teinté, même style dans toute la page
    $ICONE = 'flex h-10 w-10 flex-shrink-0 items-center justify-center bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300';
    $avantages = [['notes', __('Bulletins automatiques')], ['cloche', __('Parents prévenus')], ['sauvegarde', __('Sauvegarde quotidienne')]];
    $modules = [
        ['notes', __('Notes et bulletins'), __('Moyennes et rangs calculés.')],
        ['absences', __('Absences'), __('Parents prévenus le jour même.')],
        ['finances', __('Paiements'), __('Tranches, reçus et retards.')],
        ['horloge', __('Emploi du temps'), __('Par classe et par enseignant.')],
        ['parcours', __('Parcours'), __('Toute la scolarité, année par année.')],
    ];
    $questions = [
        [__('Faut-il installer quelque chose ?'), __('Non. Le personnel utilise un navigateur. Les élèves et les parents utilisent l\'application mobile.')],
        [__('Chaque école voit-elle les données des autres ?'), __('Non. Chaque école a son propre espace, visible seulement par son personnel et ses familles.')],
        [__('Nos règles de notation sont différentes. Est-ce un problème ?'), __('Non. Trimestres ou semestres, note maximale, note de passage : chaque école choisit ses réglages.')],
        [__('Comment se passe la mise en place ?'), __('Votre école reçoit son espace avec son logo et sa couleur. Nous vous guidons pour saisir les classes, les matières, les enseignants et les élèves.')],
        [__('Pouvons-nous récupérer nos données ?'), __('Oui. Élèves, notes, relevés et caisse s\'exportent en PDF ou en Excel à tout moment.')],
    ];
@endphp

@push('tete')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    'name' => 'GEST\'PARC',
    'applicationCategory' => 'EducationalApplication',
    'operatingSystem' => 'Web, Android, iOS',
    'description' => __('Gestion scolaire et suivi du parcours des élèves.'),
    'url' => route('site.accueil'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush

@section('contenu')
    {{-- ============ ACCUEIL ============ --}}
    <section class="relative overflow-hidden pt-20">
        <div aria-hidden="true" data-reveal="panneau" class="absolute inset-y-0 right-0 hidden w-[34%] lg:block"><span class="block h-full w-full bg-primary-50 dark:bg-primary-500/10"></span></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pb-20 pt-10 sm:px-6 lg:min-h-[calc(100svh-5rem)] lg:grid-cols-12 lg:gap-10 lg:px-8 lg:pb-16 lg:pt-6">
            <div class="min-w-0 lg:col-span-6">
                <h1 data-reveal class="font-display text-[clamp(2.4rem,4.6vw,4.1rem)] font-semibold leading-[1.04] tracking-[-0.03em]">
                    {{ __('Toute l’école') }}<br>{{ __('dans une seule') }}<br>{{ __('application.') }}
                </h1>

                <p data-reveal data-delai="150" class="mt-6 max-w-md text-lg leading-relaxed text-gray-600 dark:text-gray-300">
                    {{ __('Notes, bulletins, absences et paiements dans un seul outil. Les familles suivent tout sur leur téléphone.') }}
                </p>

                <div data-reveal data-delai="250" class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('site.demo') }}" class="{{ $B }}">{{ __('Demander une démo') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
                    <a href="{{ route('site.fonctionnalites') }}" class="{{ $BC }}">{{ __('Voir les fonctionnalités') }}</a>
                </div>

                <ul data-reveal data-delai="350" class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm font-medium text-gray-700 dark:text-gray-300">
                    @foreach ($avantages as [$icone, $avantage])
                        <li class="flex items-center gap-2"><x-site.icone :nom="$icone" class="h-[1.1rem] w-[1.1rem] flex-shrink-0 text-primary-600 dark:text-primary-400" />{{ $avantage }}</li>
                    @endforeach
                </ul>
            </div>

            {{-- Le tableau de bord de la direction, et l'application des familles devant --}}
            <div aria-hidden="true" data-reveal="scale" data-delai="200" class="relative min-w-0 pb-16 lg:col-span-6 lg:pb-12">
                <div class="overflow-hidden border border-gray-200 bg-white shadow-[0_40px_80px_-40px_rgb(15_23_42/.35)] dark:border-white/10 dark:bg-[#0d1117]">
                    <div class="flex items-center gap-1.5 border-b border-gray-200 px-3 py-2 dark:border-white/10">
                        <span class="h-2 w-2 rounded-full bg-gray-300 dark:bg-white/20"></span><span class="h-2 w-2 rounded-full bg-gray-300 dark:bg-white/20"></span><span class="h-2 w-2 rounded-full bg-gray-300 dark:bg-white/20"></span>
                        <span class="ml-3 text-[11px] text-gray-400">GEST’PARC · {{ __('Tableau de bord') }}</span>
                    </div>
                    <div data-echelle="760"><div class="w-[760px]"><x-site.ecran-direction /></div></div>
                </div>
                <div class="absolute bottom-0 right-2 w-[27%] max-w-[160px] sm:right-4 lg:-right-6 lg:bottom-0">
                    <div data-echelle="290"><div class="w-[290px]"><x-site.telephone><x-site.ecran-eleve /></x-site.telephone></div></div>
                </div>
            </div>
        </div>
        <p class="sr-only">{{ __('Écrans de GEST’PARC avec des données fictives.') }}</p>
    </section>

    {{-- ============ FONCTIONNALITÉS : la fiche d'une élève, module par module (exemple fictif) ============ --}}
    <section class="border-t border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02] lg:py-24">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-12 lg:gap-10 lg:px-8"
             x-data="{ o: 0, auto: !matchMedia('(prefers-reduced-motion: reduce)').matches }"
             x-init="setInterval(() => { if (auto) o = (o + 1) % {{ count($modules) }} }, 5000)">
            <div class="min-w-0 lg:col-span-4">
                <h2 data-reveal class="{{ $H2 }}">{{ __('Une fiche par élève, tout au même endroit.') }}</h2>
                <p data-reveal class="mt-4 text-lg text-gray-600 dark:text-gray-400">{{ __('Saisie une fois à l’inscription. Le reste s’ajoute tout seul.') }}</p>

                {{-- Sur grand écran, la liste des modules sert d'onglets --}}
                <ul data-reveal class="mt-8 hidden space-y-1 lg:block">
                    @foreach ($modules as $n => [$icone, $titre, $resume])
                        <li>
                            <button type="button" @click="o = {{ $n }}; auto = false" :aria-pressed="(o === {{ $n }}).toString()"
                                    class="flex w-full items-center gap-4 px-3 py-3 text-left transition duration-300"
                                    :class="o === {{ $n }} ? 'bg-white shadow-sm ring-1 ring-gray-200 dark:bg-white/5 dark:ring-white/10' : 'hover:bg-white/60 dark:hover:bg-white/[0.03]'">
                                <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center transition-colors duration-300"
                                      :class="o === {{ $n }} ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300'">
                                    <x-site.icone :nom="$icone" class="h-5 w-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block font-semibold">{{ $titre }}</span>
                                    <span class="block text-sm text-gray-500 dark:text-gray-400">{{ $resume }}</span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>

                <a data-reveal href="{{ route('site.fonctionnalites') }}" class="group mt-8 inline-flex items-center gap-2 text-sm font-semibold">{{ __('Toutes les fonctionnalités') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>

            <div data-reveal class="min-w-0 lg:col-span-8">
                <div class="bg-white shadow-[0_30px_60px_-40px_rgb(15_23_42/.35)] ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                    {{-- En-tête de la fiche --}}
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3 border-b border-gray-100 px-5 py-4 dark:border-white/10 sm:px-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-primary-100 font-display font-semibold text-primary-700 dark:bg-primary-500/20 dark:text-primary-200">AM</span>
                            <div>
                                <p class="font-display font-semibold">Awa Mbemba</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">3e A · LP-2022-0147</p>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Parent :') }} <span class="text-gray-800 dark:text-gray-200">Paul Mbemba</span></p>
                        <span class="ml-auto text-[11px] text-gray-400">{{ __('Exemple fictif') }}</span>
                    </div>

                    {{-- Onglets --}}
                    <div role="tablist" aria-label="{{ __('Modules') }}" class="flex gap-1 overflow-x-auto border-b border-gray-100 px-3 dark:border-white/10 sm:px-4 lg:hidden">
                        @foreach ($modules as $n => [$icone, $onglet])
                            <button type="button" role="tab" :aria-selected="(o === {{ $n }}).toString()" @click="o = {{ $n }}; auto = false"
                                    class="relative flex items-center gap-1.5 whitespace-nowrap px-3 py-3 text-sm font-medium transition-colors"
                                    :class="o === {{ $n }} ? 'text-gray-950 dark:text-white' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'">
                                <x-site.icone :nom="$icone" class="h-4 w-4" />{{ $onglet }}
                                <span aria-hidden="true" class="absolute inset-x-3 -bottom-px h-0.5 bg-primary-600 transition-opacity" :class="o === {{ $n }} ? 'opacity-100' : 'opacity-0'"></span>
                            </button>
                        @endforeach
                    </div>

                    <div class="hidden items-center gap-2 border-b border-gray-100 px-6 py-3 text-sm font-semibold dark:border-white/10 lg:flex">
                        @foreach ($modules as $n => [$icone, $titre])
                            <span x-show="o === {{ $n }}" @if($n) x-cloak @endif class="flex items-center gap-2"><x-site.icone :nom="$icone" class="h-4 w-4 text-primary-600 dark:text-primary-400" />{{ $titre }}</span>
                        @endforeach
                    </div>

                    {{-- Contenu de chaque onglet --}}
                    <div class="grid min-h-[19rem] text-sm lg:min-h-[24rem] [&>div]:col-start-1 [&>div]:row-start-1">
                        {{-- Notes --}}
                        <div x-show="o === 0" x-transition.opacity.duration.300ms class="p-5 sm:p-6">
                            <table class="w-full">
                                <thead><tr class="text-left text-xs text-gray-500 dark:text-gray-400"><th class="pb-2 font-medium">{{ __('Matière') }}</th><th class="pb-2 text-right font-medium">{{ __('Coef.') }}</th><th class="pb-2 text-right font-medium">{{ __('Moyenne') }}</th></tr></thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                    @foreach ([[__('Français'), 4, '14,50'], [__('Mathématiques'), 4, '14,00'], [__('Anglais'), 2, '15,00'], [__('Histoire-géo'), 2, '13,50']] as [$matiere, $coef, $moyenne])
                                        <tr><td class="py-2.5">{{ $matiere }}</td><td class="py-2.5 text-right tabular-nums text-gray-500">{{ $coef }}</td><td class="py-2.5 text-right font-medium tabular-nums">{{ $moyenne }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <div class="mt-4 flex flex-wrap items-baseline justify-between gap-2 border-t border-gray-200 pt-4 dark:border-white/10">
                                <span class="font-medium">{{ __('Moyenne du 1er trimestre') }}</span>
                                <span><span class="font-display text-xl font-semibold tabular-nums">14,25</span> <span class="text-gray-500">/ 20 · {{ __('5e sur 38') }}</span></span>
                            </div>
                        </div>
                        {{-- Absences --}}
                        <div x-show="o === 1" x-cloak x-transition.opacity.duration.300ms class="p-5 sm:p-6">
                            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                                <li class="flex flex-wrap items-center justify-between gap-2 py-3"><span><span class="font-medium">{{ __('Mardi 14 octobre') }}</span> <span class="text-gray-500">· {{ __('Anglais, 10 h') }}</span></span><span class="text-xs font-medium text-emerald-700 dark:text-emerald-400">{{ __('Justifiée par le parent') }}</span></li>
                                <li class="flex flex-wrap items-center justify-between gap-2 py-3"><span><span class="font-medium">{{ __('Jeudi 6 novembre') }}</span> <span class="text-gray-500">· {{ __('Mathématiques, 8 h') }}</span></span><span class="text-xs font-medium text-amber-700 dark:text-amber-400">{{ __('À justifier') }}</span></li>
                            </ul>
                            <p class="mt-5 bg-gray-50 px-4 py-3 text-gray-600 dark:bg-white/5 dark:text-gray-300">{{ __('Paul Mbemba a été prévenu sur son téléphone le jour même.') }}</p>
                        </div>
                        {{-- Paiements --}}
                        <div x-show="o === 2" x-cloak x-transition.opacity.duration.300ms class="p-5 sm:p-6">
                            <p class="flex items-baseline justify-between"><span class="font-medium">{{ __('Frais de scolarité 2025-2026') }}</span><span class="tabular-nums text-gray-500">120 000 / 180 000 FCFA</span></p>
                            <div class="mt-3 h-1.5 bg-gray-100 dark:bg-white/10"><div class="h-full w-2/3 bg-primary-600"></div></div>
                            <ul class="mt-4 divide-y divide-gray-100 dark:divide-white/5">
                                @foreach ([[__('1re tranche'), __('Payée le 15 septembre'), __('Reçu n° 0412'), true], [__('2e tranche'), __('Payée le 12 janvier'), __('Reçu n° 0987'), true], [__('3e tranche'), __('À payer avant le 15 mars'), '', false]] as [$tranche, $etat, $recu, $payee])
                                    <li class="flex flex-wrap items-center justify-between gap-2 py-3"><span><span class="font-medium">{{ $tranche }}</span> <span class="tabular-nums text-gray-500">· 60 000 FCFA</span></span><span class="text-xs {{ $payee ? 'text-gray-600 dark:text-gray-300' : 'font-medium text-amber-700 dark:text-amber-400' }}">{{ $etat }}@if($recu) · {{ $recu }}@endif</span></li>
                                @endforeach
                            </ul>
                        </div>
                        {{-- Emploi du temps --}}
                        <div x-show="o === 3" x-cloak x-transition.opacity.duration.300ms class="p-5 sm:p-6">
                            <p class="font-medium">{{ __('Lundi') }}</p>
                            <ul class="mt-3 space-y-2">
                                @foreach ([['8 h – 10 h', __('Mathématiques'), __('Salle 12')], ['10 h – 12 h', __('Français'), __('Salle 12')], ['14 h – 15 h', __('Anglais'), __('Salle 5')], ['15 h – 17 h', __('Histoire-géo'), __('Salle 12')]] as [$heure, $cours, $salle])
                                    <li class="grid grid-cols-[6.5rem_1fr_auto] items-center gap-3 border-l-2 border-primary-500 bg-gray-50 px-3 py-2.5 dark:bg-white/5"><span class="tabular-nums text-gray-500">{{ $heure }}</span><span class="font-medium">{{ $cours }}</span><span class="text-xs text-gray-500">{{ $salle }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                        {{-- Parcours --}}
                        <div x-show="o === 4" x-cloak x-transition.opacity.duration.300ms class="p-5 sm:p-6">
                            <ol class="divide-y divide-gray-100 dark:divide-white/5">
                                @foreach ([['2022-2023', '6e', '12,40', __('Admise')], ['2023-2024', '5e', '13,15', __('Admise')], ['2024-2025', '4e', '13,80', __('Admise')], ['2025-2026', '3e', '14,25', __('En cours')]] as [$annee, $classe, $moyenne, $decision])
                                    <li class="grid grid-cols-[5.5rem_3rem_1fr_auto] items-center gap-3 py-3"><span class="tabular-nums text-gray-500">{{ $annee }}</span><span class="font-display font-semibold">{{ $classe }}</span><span class="tabular-nums">{{ $moyenne }} / 20</span><span class="text-xs font-medium {{ $decision === __('En cours') ? 'text-gray-500' : 'text-emerald-700 dark:text-emerald-400' }}">{{ $decision }}</span></li>
                                @endforeach
                            </ol>
                            <p class="mt-4 text-gray-500 dark:text-gray-400">{{ __('Certificat de scolarité et livret de parcours en PDF, en un clic.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ PARCOURS DE L'ÉLÈVE (exemple fictif) ============ --}}
    @php
        $annees = [['6e', '2021', 12.40, true], ['5e', '2022', 13.15, true], ['4e', '2023', 9.20, false], ['4e', '2024', 11.80, true], ['3e', '2025', 14.05, true]];
    @endphp
    <section class="bg-[#0b0f17] py-20 text-white lg:py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-14 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
            <div class="min-w-0 lg:col-span-5">
                <h2 data-reveal class="{{ $H2 }}">{{ __('Toute la scolarité, sans rien perdre.') }}</h2>
                <p data-reveal class="mt-4 max-w-md text-lg text-white/70">{{ __('Classes, moyennes et décisions de chaque année, depuis l’arrivée de l’élève.') }}</p>
                <ul data-reveal class="mt-8 space-y-4">
                    @foreach ([['document', __('Certificat de scolarité en un clic')], ['export', __('Livret de parcours en PDF')], ['ecole', __('Historique prêt en cas de changement d’école')]] as [$icone, $texte])
                        <li class="flex items-center gap-4"><span class="flex h-10 w-10 flex-shrink-0 items-center justify-center bg-white/10 text-primary-300"><x-site.icone :nom="$icone" class="h-5 w-5" /></span><span class="font-medium">{{ $texte }}</span></li>
                    @endforeach
                </ul>
                <a data-reveal href="{{ route('site.parcours') }}" class="group mt-10 inline-flex items-center gap-2 bg-white px-6 py-3.5 text-sm font-semibold text-gray-950 transition hover:bg-primary-200">{{ __('Découvrir le parcours') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>

            {{-- Fiche de parcours : moyennes de chaque année, ligne de passage à 10 --}}
            <div data-reveal class="min-w-0 border border-white/10 bg-white/[0.04] lg:col-span-7">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-3 border-b border-white/10 px-5 py-4 sm:px-6">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-primary-500/20 font-display font-semibold text-primary-200">JM</span>
                    <div class="mr-auto">
                        <p class="font-display font-semibold">Junior Massamba</p>
                        <p class="text-xs text-white/50">LP-2021-0093 · {{ __('arrivé en 6e') }}</p>
                    </div>
                    <span class="bg-emerald-400/10 px-2.5 py-1 text-xs font-medium text-emerald-300">{{ __('5 années suivies') }}</span>
                    <span class="bg-amber-400/10 px-2.5 py-1 text-xs font-medium text-amber-300">{{ __('1 redoublement') }}</span>
                </div>
                <div class="py-5 pl-10 pr-5 pt-8 sm:pr-6" role="img" aria-label="{{ __('Moyennes annuelles : 12,40 ; 13,15 ; 9,20 ; 11,80 ; 14,05') }}">
                    <div class="relative h-52">
                        <div class="relative flex h-full items-end gap-3 sm:gap-5">
                            @foreach ($annees as [$classe, $annee, $moyenne, $admis])
                                <div class="flex h-full flex-1 flex-col justify-end">
                                    <span class="mb-1.5 text-center text-xs font-semibold tabular-nums {{ $admis ? 'text-white' : 'text-amber-300' }}">{{ number_format($moyenne, 2, ',', '') }}</span>
                                    <span class="mx-auto block w-full max-w-[3.25rem] {{ $admis ? 'bg-primary-400' : 'bg-amber-400' }}" style="height: {{ $moyenne / 20 * 100 }}%"></span>
                                </div>
                            @endforeach
                        </div>
                        <span aria-hidden="true" class="pointer-events-none absolute inset-x-0 border-t border-dashed border-white/50" style="bottom: 50%"></span>
                        <span aria-hidden="true" class="absolute -left-1 -translate-y-full bg-[#11151d] px-1 pb-0.5 text-[11px] text-white/60" style="bottom: 50%; transform: translateY(50%) translateX(-100%)">10</span>
                    </div>
                    <div class="mt-3 flex gap-3 border-t border-white/10 pt-3 sm:gap-5">
                        @foreach ($annees as [$classe, $annee, $moyenne, $admis])
                            <div class="flex-1 text-center"><span class="block font-display font-semibold">{{ $classe }}</span><span class="block text-[11px] text-white/50">{{ $annee }}</span></div>
                        @endforeach
                    </div>
                    <p class="mt-5 text-right text-[11px] text-white/40">{{ __('Exemple fictif') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ FAMILLES : APPLICATION MOBILE ============ --}}
    <section class="py-20 lg:py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8">
            {{-- Le téléphone sort d'un bloc de couleur, coupé par le bas --}}
            <div aria-hidden="true" data-reveal class="order-2 flex h-[470px] justify-center overflow-hidden bg-primary-50 px-6 pt-12 dark:bg-primary-500/10 sm:h-[560px] lg:order-1">
                <div class="w-[260px] flex-shrink-0"><x-site.telephone><x-site.ecran-parent /></x-site.telephone></div>
            </div>
            <div class="order-1 min-w-0 lg:order-2">
                <h2 data-reveal class="{{ $H2 }}">{{ __('Les familles suivent tout, en temps réel.') }}</h2>
                <p data-reveal class="mt-4 max-w-md text-lg text-gray-600 dark:text-gray-300">{{ __('Une application pour les parents et les élèves. Tous les enfants dans un seul compte.') }}</p>
                <ul data-reveal class="mt-8 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                    @foreach ([['notes', __('Notes et moyennes')], ['document', __('Bulletins en PDF')], ['absences', __('Absences à justifier')], ['finances', __('Paiements et reçus')], ['horloge', __('Emploi du temps')], ['cloche', __('Notifications')]] as [$icone, $point])
                        <li class="flex items-center gap-3.5"><span class="{{ $ICONE }}"><x-site.icone :nom="$icone" class="h-5 w-5" /></span><span class="font-medium">{{ $point }}</span></li>
                    @endforeach
                </ul>
                <a data-reveal href="{{ route('application-mobile') }}" class="{{ $B }} mt-10">{{ __('Obtenir l\'application') }} <x-site.icone nom="mobile" class="h-4 w-4" /></a>
            </div>
        </div>
    </section>

    {{-- ============ QUESTIONS ============ --}}
    <section class="border-t border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02] lg:py-24">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_1.6fr] lg:px-8">
            <div>
                <h2 data-reveal class="{{ $H2 }}">{{ __('Questions fréquentes') }}</h2>
                @if ($wa = \App\Support\Site::whatsapp())
                    <a data-reveal href="{{ $wa }}" target="_blank" rel="noopener" class="group mt-6 inline-flex items-center gap-2 text-sm font-semibold">
                        <x-site.icone nom="message" class="h-4 w-4 text-primary-600 dark:text-primary-400" />{{ __('Une autre question ? Écrivez-nous') }}
                    </a>
                @endif
            </div>
            <div x-data="{ ouverte: null }" class="border-t border-gray-300 dark:border-white/15">
                @foreach ($questions as $i => [$question, $reponse])
                    <div class="border-b border-gray-300 dark:border-white/15">
                        <h3>
                            <button type="button" @click="ouverte = ouverte === {{ $i }} ? null : {{ $i }}" :aria-expanded="(ouverte === {{ $i }}).toString()" aria-controls="reponse-{{ $i }}"
                                    class="flex w-full items-center justify-between gap-6 py-5 text-left font-medium sm:text-lg">
                                {{ $question }}
                                <span aria-hidden="true" class="flex-shrink-0 text-gray-400 transition-transform duration-300" :class="ouverte === {{ $i }} ? '-rotate-90' : 'rotate-90'"><x-site.icone nom="chevron" class="h-5 w-5" /></span>
                            </button>
                        </h3>
                        <div id="reponse-{{ $i }}" class="repli" :class="ouverte === {{ $i }} && 'ouvert'">
                            <div><p class="max-w-2xl pb-5 text-gray-600 dark:text-gray-400">{{ $reponse }}</p></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <x-site.appel />
@endsection
