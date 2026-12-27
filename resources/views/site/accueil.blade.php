@extends('layouts.site')
@section('description', __('GEST\'PARC réunit la gestion de l\'école et le suivi du parcours de chaque élève : inscriptions, notes, bulletins, absences, emplois du temps, paiements et application mobile pour les familles.'))

@php
    $B = \App\Support\Site::BOUTON;
    $BC = \App\Support\Site::BOUTON_CONTOUR;
    // Titres de section : une seule taille pour toute la page
    $H2 = \App\Support\Site::TITRE;
    $avantages = [__('Bulletins calculés automatiquement'), __('Parents prévenus des absences et des bulletins'), __('Données sauvegardées chaque jour')];
    // Extrait de bulletin (exemple fictif) : la moyenne est bien la moyenne pondérée des lignes
    $bulletin = [[__('Français'), 4, '14,50'], [__('Mathématiques'), 4, '12,75'], [__('Anglais'), 2, '15,00'], [__('Histoire-géo'), 2, '13,25']];
    $modules = [
        ['finances', __('Paiements'), __('Échéances, reçus, retards et relances.')],
        ['absences', __('Absences'), __('Appel par classe, justification par les parents.')],
        ['eleves', __('Inscriptions'), __('Dossiers, matricules et réinscriptions.')],
        ['horloge', __('Emplois du temps'), __('Par classe et par enseignant.')],
        ['cours', __('Cours en ligne'), __('Des cours en PDF, lus sur le mobile.')],
        ['message', __('Messages'), __('À une classe, aux parents ou à tous.')],
        ['export', __('Exports'), __('Listes et relevés en PDF ou Excel.')],
        ['reglages', __('Réglages de l\'école'), __('Trimestres ou semestres, note sur 10, 20 ou 100, monnaie.')],
    ];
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

    {{-- ============ FONCTIONNALITÉS ============ --}}
    <section class="border-t border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02] lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div class="max-w-2xl">
                    <h2 data-reveal class="{{ $H2 }}">{{ __('Un élève inscrit une fois se retrouve partout.') }}</h2>
                    <p data-reveal class="mt-4 text-gray-600 dark:text-gray-400">{{ __('Ses notes, ses absences, ses paiements et ses bulletins partent de la même fiche. Personne ne recopie rien.') }}</p>
                </div>
                <a data-reveal href="{{ route('site.fonctionnalites') }}" class="group inline-flex items-center gap-2 text-sm font-semibold">{{ __('Toutes les fonctionnalités') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>

            <div class="mt-12 grid gap-4 lg:grid-cols-5">
                {{-- Notes et bulletins, avec un extrait de bulletin --}}
                <article data-reveal class="bg-white p-5 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10 sm:p-7 lg:col-span-3">
                    <div class="flex items-center gap-3">
                        <x-site.icone nom="notes" class="h-5 w-5 text-primary-600 dark:text-primary-400" />
                        <h3 class="text-xl font-semibold">{{ __('Notes et bulletins') }}</h3>
                    </div>
                    <p class="mt-2 max-w-lg text-sm text-gray-600 dark:text-gray-400">{{ __('Saisie des notes ou import Excel, moyennes avec coefficients, rangs, bulletins prêts à imprimer et tableau d’honneur.') }}</p>

                    <div aria-hidden="true" class="mt-6 border border-gray-200 text-sm dark:border-white/10">
                        <div class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-4 py-2.5 dark:border-white/10 dark:bg-white/[0.03]">
                            <span class="font-semibold">{{ __('1er trimestre') }}</span>
                            <span class="text-xs text-gray-500">{{ __('3e A · exemple fictif') }}</span>
                        </div>
                        <table class="w-full">
                            <thead><tr class="text-left text-xs text-gray-500"><th class="px-4 py-2 font-medium">{{ __('Matière') }}</th><th class="px-4 py-2 text-right font-medium">{{ __('Coef.') }}</th><th class="px-4 py-2 text-right font-medium">{{ __('Moyenne') }}</th></tr></thead>
                            <tbody>
                                @foreach ($bulletin as [$matiere, $coef, $moyenne])
                                    <tr class="border-t border-gray-100 dark:border-white/5"><td class="px-4 py-2">{{ $matiere }}</td><td class="px-4 py-2 text-right tabular-nums text-gray-500">{{ $coef }}</td><td class="px-4 py-2 text-right font-medium tabular-nums">{{ $moyenne }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-t border-gray-200 px-4 py-3 dark:border-white/10">
                            <span class="font-semibold">{{ __('Moyenne générale') }}</span>
                            <span class="tabular-nums"><span class="font-display text-lg font-semibold">13,79</span> <span class="text-gray-500">/ 20 · {{ __('5e sur 38') }}</span></span>
                        </div>
                    </div>
                </article>

                <div class="grid grid-cols-2 gap-px bg-gray-200 ring-1 ring-gray-200 dark:bg-white/10 dark:ring-white/10 lg:col-span-2">
                    @foreach ($modules as [$icone, $titre, $texte])
                        <div data-reveal="fade" class="bg-white p-4 dark:bg-gray-900 sm:p-5">
                            <div class="flex items-center gap-2.5">
                                <x-site.icone :nom="$icone" class="h-4 w-4 flex-shrink-0 text-primary-600 dark:text-primary-400" />
                                <h3 class="font-semibold">{{ $titre }}</h3>
                            </div>
                            <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-400 sm:text-sm">{{ $texte }}</p>
                        </div>
                    @endforeach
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
