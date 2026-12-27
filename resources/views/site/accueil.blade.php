@extends('layouts.site')
@section('description', __('GEST\'PARC réunit la gestion de l\'école et le suivi du parcours de chaque élève : inscriptions, notes, bulletins, absences, emplois du temps, paiements et application mobile pour les familles.'))

@php
    $B = \App\Support\Site::BOUTON;
    $BC = \App\Support\Site::BOUTON_CONTOUR;
    // Titres de section : une seule taille pour toute la page
    $H2 = \App\Support\Site::TITRE;
    $avantages = [__('Bulletins calculés automatiquement'), __('Parents prévenus des absences et des bulletins'), __('Données sauvegardées chaque jour')];
    $questions = [
        [__('Faut-il installer quelque chose ?'), __('Non. Le personnel utilise GEST’PARC dans un navigateur, sur ordinateur, tablette ou téléphone. Les élèves et les parents utilisent l\'application mobile.')],
        [__('Chaque école voit-elle les données des autres ?'), __('Non. Chaque école a son propre espace : ses élèves, ses notes et ses paiements ne sont visibles que par son personnel et ses familles.')],
        [__('Nos règles de notation sont différentes. Est-ce un problème ?'), __('Non. Chaque école choisit trimestres ou semestres, la note maximale et la note de passage. Les moyennes et les bulletins suivent ces réglages.')],
        [__('Comment se passe la mise en place ?'), __('Après la démonstration, votre école reçoit son espace avec son logo et sa couleur. Nous vous guidons pour saisir l\'année, les classes, les matières, les enseignants et les élèves, puis le personnel et les familles reçoivent leurs accès.')],
        [__('Pouvons-nous récupérer nos données ?'), __('Oui. Les listes d\'élèves, les notes, les relevés et les journaux de caisse s\'exportent en PDF ou en Excel à tout moment.')],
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
                    {{ __('Inscriptions, notes, bulletins, absences et paiements, dans un même outil pour toute l’équipe. Les familles suivent tout depuis leur téléphone.') }}
                </p>

                <div data-reveal data-delai="250" class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('site.demo') }}" class="{{ $B }}">{{ __('Demander une démo') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
                    <a href="{{ route('site.fonctionnalites') }}" class="{{ $BC }}">{{ __('Voir les fonctionnalités') }}</a>
                </div>

                <ul data-reveal data-delai="350" class="mt-10 space-y-2.5 text-sm text-gray-700 dark:text-gray-300">
                    @foreach ($avantages as $avantage)
                        <li class="flex items-center gap-2.5"><x-site.icone nom="coche" class="h-4 w-4 flex-shrink-0 text-primary-600 dark:text-primary-400" />{{ $avantage }}</li>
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
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-12 lg:gap-10 lg:px-8">
            <div class="min-w-0 lg:col-span-4 lg:pt-4">
                <h2 data-reveal class="{{ $H2 }}">{{ __('Un élève inscrit une fois se retrouve partout.') }}</h2>
                <p data-reveal class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-400">{{ __('Le secrétariat crée sa fiche à l’inscription. Ses notes, ses absences, ses paiements et son parcours s’y ajoutent au fil de l’année, sans rien recopier.') }}</p>
                <p data-reveal class="mt-6 text-sm leading-relaxed text-gray-500 dark:text-gray-400">{{ __('Et aussi : réinscriptions, cours en ligne, messages aux familles, exports PDF et Excel, réglages propres à chaque école.') }}</p>
                <a data-reveal href="{{ route('site.fonctionnalites') }}" class="group mt-8 inline-flex items-center gap-2 text-sm font-semibold">{{ __('Toutes les fonctionnalités') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>

            @php
                $onglets = [__('Notes'), __('Absences'), __('Paiements'), __('Emploi du temps'), __('Parcours')];
            @endphp
            <div data-reveal class="min-w-0 lg:col-span-8"
                 x-data="{ o: 0, auto: !matchMedia('(prefers-reduced-motion: reduce)').matches }"
                 x-init="setInterval(() => { if (auto) o = (o + 1) % {{ count($onglets) }} }, 5000)">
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
                    <div role="tablist" aria-label="{{ __('Modules') }}" class="flex gap-1 overflow-x-auto border-b border-gray-100 px-3 dark:border-white/10 sm:px-4">
                        @foreach ($onglets as $n => $onglet)
                            <button type="button" role="tab" :aria-selected="(o === {{ $n }}).toString()" @click="o = {{ $n }}; auto = false"
                                    class="relative whitespace-nowrap px-3 py-3 text-sm font-medium transition-colors"
                                    :class="o === {{ $n }} ? 'text-gray-950 dark:text-white' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'">
                                {{ $onglet }}
                                <span aria-hidden="true" class="absolute inset-x-3 -bottom-px h-0.5 bg-primary-600 transition-opacity" :class="o === {{ $n }} ? 'opacity-100' : 'opacity-0'"></span>
                            </button>
                        @endforeach
                    </div>

                    {{-- Contenu de chaque onglet --}}
                    <div class="grid min-h-[19rem] text-sm [&>div]:col-start-1 [&>div]:row-start-1">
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

    {{-- ============ PARCOURS DE L'ÉLÈVE ============ --}}
    <section class="bg-[#0b0f17] py-20 text-white lg:py-24">
        <div class="mx-auto grid max-w-7xl gap-14 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div class="lg:sticky lg:top-32 lg:self-start">
                <h2 data-reveal class="{{ $H2 }}">{{ __('Le parcours de l’élève ne se perd plus.') }}</h2>
                <p data-reveal class="mt-5 max-w-lg text-lg leading-relaxed text-white/70">{{ __('Un logiciel de gestion s\'occupe de l\'année en cours. GEST’PARC garde aussi l\'histoire de chaque élève : ses classes, ses moyennes et les décisions de chaque fin d\'année, depuis son arrivée.') }}</p>
                <a data-reveal href="{{ route('site.parcours') }}" class="group mt-8 inline-flex items-center gap-2 bg-white px-6 py-3.5 text-sm font-semibold text-gray-950 transition hover:bg-primary-200">{{ __('Découvrir le parcours scolaire') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>

            <ol aria-label="{{ __('Exemple fictif de parcours') }}" data-scroll class="relative space-y-4 pl-10">
                <span aria-hidden="true" class="absolute bottom-4 left-[0.65rem] top-4 w-px bg-white/15"></span>
                <span aria-hidden="true" class="ligne-parcours absolute bottom-4 left-[0.65rem] top-4 w-px bg-primary-400"></span>
                @foreach ([['6e', '2021-2022', '12,40', __('Admis')], ['5e', '2022-2023', '13,15', __('Admis')], ['4e', '2023-2024', '9,20', __('Redouble')], ['4e', '2024-2025', '11,80', __('Admis')], ['3e', '2025-2026', '14,05', __('Admis')]] as [$classe, $annee, $moyenne, $decision])
                    <li data-reveal class="relative">
                        <span aria-hidden="true" class="absolute -left-10 top-1/2 h-3 w-3 -translate-y-1/2 translate-x-[0.3rem] rounded-full {{ $decision === __('Redouble') ? 'bg-amber-400' : 'bg-primary-400' }}"></span>
                        <div class="grid grid-cols-[3.5rem_1fr_auto] items-center gap-4 border border-white/10 px-5 py-4">
                            <span class="font-display text-2xl font-semibold">{{ $classe }}</span>
                            <span><span class="block text-xs text-white/50">{{ $annee }}</span><span class="block font-medium tabular-nums">{{ $moyenne }} / 20</span></span>
                            <span class="text-sm {{ $decision === __('Redouble') ? 'text-amber-300' : 'text-emerald-300' }}">{{ $decision }}</span>
                        </div>
                    </li>
                @endforeach
                <li class="text-xs text-white/40">{{ __('Exemple fictif') }}</li>
            </ol>
        </div>
    </section>

    {{-- ============ FAMILLES : APPLICATION MOBILE ============ --}}
    <section class="py-20 lg:py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8">
            {{-- Le téléphone sort d'un bloc de couleur, coupé par le bas --}}
            <div aria-hidden="true" data-reveal class="order-2 flex h-[470px] justify-center overflow-hidden bg-primary-50 px-6 pt-12 dark:bg-primary-500/10 sm:h-[560px] lg:order-1">
                <div class="w-[260px] flex-shrink-0"><x-site.telephone><x-site.ecran-parent /></x-site.telephone></div>
            </div>
            <div class="order-1 lg:order-2">
                <h2 data-reveal class="{{ $H2 }}">{{ __('Les familles suivent tout, en temps réel.') }}</h2>
                <p data-reveal class="mt-5 max-w-lg text-lg leading-relaxed text-gray-600 dark:text-gray-300">{{ __('Les parents et les élèves ont leur application. Un parent qui a plusieurs enfants les retrouve tous dans le même compte.') }}</p>
                <ul data-reveal class="mt-7 grid gap-3 text-gray-700 dark:text-gray-300 sm:grid-cols-2">
                    @foreach ([__('Notes et moyennes'), __('Bulletins en PDF'), __('Absences à justifier'), __('Paiements et reçus'), __('Emploi du temps'), __('Notifications de l’école')] as $point)
                        <li class="flex items-center gap-2.5"><x-site.icone nom="coche" class="h-4 w-4 flex-shrink-0 text-primary-600 dark:text-primary-400" />{{ $point }}</li>
                    @endforeach
                </ul>
                <a data-reveal href="{{ route('application-mobile') }}" class="{{ $B }} mt-9">{{ __('Obtenir l\'application') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>
        </div>
    </section>

    {{-- ============ QUESTIONS ============ --}}
    <section class="border-t border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02] lg:py-24">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_1.6fr] lg:px-8">
            <h2 data-reveal class="{{ $H2 }}">{{ __('Questions fréquentes') }}</h2>
            <div x-data="{ ouverte: null }" class="border-t border-gray-300 dark:border-white/15">
                @foreach ($questions as $i => [$question, $reponse])
                    <div class="border-b border-gray-300 dark:border-white/15">
                        <h3>
                            <button type="button" @click="ouverte = ouverte === {{ $i }} ? null : {{ $i }}" :aria-expanded="(ouverte === {{ $i }}).toString()" aria-controls="reponse-{{ $i }}"
                                    class="flex w-full items-center justify-between gap-6 py-5 text-left font-medium sm:text-lg">
                                {{ $question }}
                                <span aria-hidden="true" class="relative h-4 w-4 flex-shrink-0">
                                    <span class="absolute inset-x-0 top-1/2 h-px bg-current"></span>
                                    <span class="absolute inset-y-0 left-1/2 w-px bg-current transition-transform duration-300" :class="ouverte === {{ $i }} && 'rotate-90 scale-0'"></span>
                                </span>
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
