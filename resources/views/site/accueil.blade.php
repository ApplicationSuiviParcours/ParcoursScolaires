@extends('layouts.site')
@section('description', __('GEST\'PARC réunit la gestion de l\'école et le suivi du parcours de chaque élève : inscriptions, notes, bulletins, absences, emplois du temps, paiements et application mobile pour les familles.'))

@php
    $B = \App\Support\Site::BOUTON;
    $BC = \App\Support\Site::BOUTON_CONTOUR;
    $problemes = [
        ['notes', __('Bulletins'), __('Des soirées à recopier des notes et calculer des moyennes, avec des erreurs qui fâchent les familles.'), __('Moyennes, rangs et bulletins calculés tout seuls, prêts à imprimer.')],
        ['finances', __('Frais de scolarité'), __('Des cahiers de caisse, des reçus perdus et des retards découverts trop tard.'), __('Un reçu pour chaque paiement, les retards listés, les familles relancées.')],
        ['message', __('Familles'), __('Les parents apprennent les absences et les mauvaises notes au moment du bulletin.'), __('Les parents suivent notes, absences et paiements sur leur téléphone.')],
        ['parcours', __('Dossiers'), __('Quand un élève change de classe ou d\'école, son historique disparaît avec les papiers.'), __('Le parcours est gardé d\'une année à l\'autre, avec livret et certificats.')],
    ];
    $modules = [__('Inscriptions'), __('Notes'), __('Bulletins'), __('Absences'), __('Emplois du temps'), __('Paiements'), __('Reçus'), __('Cours en ligne'), __('Messages'), __('Parcours scolaire'), __('Certificats'), __('Application mobile')];
    $espaces = [
        ['ecole', __('Direction'), __('Sur le site'), __('Toute l\'école en un coup d\'œil : élèves, classes, enseignants, notes, décisions de fin d\'année, messages et réglages.'), [__('Inscriptions et réinscriptions'), __('Bulletins et tableau d\'honneur'), __('Décisions de fin d\'année'), __('Journal des actions')]],
        ['finances', __('Comptabilité'), __('Sur le site'), __('Chaque franc encaissé est suivi, chaque retard est visible.'), [__('Tarifs par classe ou par niveau'), __('Reçus et journal de caisse'), __('Liste des retards'), __('Relances par e-mail')]],
        ['notes', __('Enseignants'), __('Sur le site et le mobile'), __('Les outils de la classe, sans paperasse.'), [__('Évaluations et saisie des notes'), __('Appel de la classe'), __('Cours en PDF'), __('Emploi du temps')]],
        ['mobile', __('Familles'), __('Sur l\'application mobile'), __('Les parents et les élèves suivent tout depuis leur téléphone.'), [__('Notes et bulletins'), __('Absences à justifier'), __('Paiements et reçus'), __('Parcours et certificats')]],
    ];
    $reglages = [__('Trimestres'), __('Semestres'), __('Note sur 20'), __('Note sur 10'), __('Note de passage'), __('Monnaie de l\'école'), __('Logo de l\'école'), __('Couleur de l\'école'), __('Préfixe des matricules'), __('Coefficients par matière')];
    $etapes = [
        [__('Démonstration'), __('Nous vous montrons l\'application et parlons de l\'organisation de votre école.')],
        [__('Votre espace'), __('Votre école reçoit son espace, avec son logo, sa couleur et ses réglages.')],
        [__('Mise en place'), __('Année, classes, matières, enseignants, élèves : nous vous guidons pas à pas.')],
        [__('Démarrage'), __('Le personnel reçoit ses accès, les familles installent l\'application.')],
    ];
    $questions = [
        [__('Faut-il installer quelque chose ?'), __('Non. Le personnel utilise GEST\'PARC dans un navigateur, sur ordinateur, tablette ou téléphone. Les élèves et les parents utilisent l\'application mobile.')],
        [__('Chaque école voit-elle les données des autres ?'), __('Non. Chaque école a son propre espace : ses élèves, ses notes et ses paiements ne sont visibles que par son personnel et ses familles.')],
        [__('Nos règles de notation sont différentes. Est-ce un problème ?'), __('Non. Chaque école choisit trimestres ou semestres, la note maximale et la note de passage. Les moyennes et les bulletins suivent ces réglages.')],
        [__('Comment les parents se connectent-ils ?'), __('L\'école leur remet un identifiant et un mot de passe provisoire. Ils le changent à la première connexion dans l\'application mobile.')],
        [__('Pouvons-nous récupérer nos données ?'), __('Oui. Les listes d\'élèves, les notes, les relevés et les journaux de caisse s\'exportent en PDF ou en Excel à tout moment.')],
        [__('Que se passe-t-il à la fin de l\'abonnement ?'), __('Rien n\'est effacé. Après une période de grâce, l\'école passe en lecture seule : tout reste consultable et exportable jusqu\'au renouvellement.')],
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
    {{-- ============ ACCROCHE ============ --}}
    <section class="relative overflow-hidden pt-20">
        {{-- Panneau de couleur à droite, qui glisse à l'arrivée --}}
        <div aria-hidden="true" data-reveal="panneau" class="absolute inset-y-0 right-0 hidden w-[38%] lg:block"><span class="block h-full w-full bg-primary-100 dark:bg-primary-500/10"></span></div>

        <div class="relative mx-auto grid min-h-[calc(100svh-5rem)] max-w-7xl items-center gap-16 px-4 pb-16 pt-10 sm:px-6 lg:grid-cols-12 lg:gap-8 lg:px-8 lg:pb-24">
            <div class="lg:col-span-7">
                <p data-reveal class="inline-flex items-center gap-2 text-sm font-medium text-primary-700 dark:text-primary-300">
                    <x-site.icone nom="bouclier" class="h-4 w-4" />{{ __('Gestion scolaire et parcours des élèves') }}
                </p>

                <h1 data-split class="mt-5 text-[clamp(2.7rem,6.4vw,5.6rem)] font-semibold leading-[.98] tracking-[-0.035em]">
                    {{ __('Toute l\'école') }}<br>
                    {{ __('dans une seule') }}<br>
                    <span class="inline-flex items-end gap-[.25em]">
                        {{-- Courbe de progression qui se dessine : le parcours de l'élève --}}
                        <svg aria-hidden="true" viewBox="0 0 180 60" class="mb-[.12em] h-[.62em] w-auto flex-shrink-0" fill="none">
                            <polygon points="22,58 62,58 62,30 92,46 92,16 124,34 124,4 170,58" class="trace-fond fill-primary-300/70 dark:fill-primary-500/40" />
                            <polyline pathLength="1" points="2,52 52,52 52,20 82,40 82,10 114,28 114,2 160,52 178,52" class="trace stroke-gray-950 dark:stroke-white" stroke-width="2.5" stroke-linejoin="round" />
                        </svg>
                        <span>{{ __('application.') }}</span>
                    </span>
                </h1>

                <p data-reveal data-delai="550" class="mt-7 max-w-lg text-lg leading-relaxed text-gray-600 dark:text-gray-300">
                    {{ __('Inscriptions, notes, bulletins, absences, paiements et parcours de chaque élève. La direction, la comptabilité et les enseignants travaillent ensemble ; les familles suivent tout sur leur téléphone.') }}
                </p>

                <div data-reveal data-delai="700" class="mt-9 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('site.demo') }}" class="{{ $B }}">{{ __('Demander une démo') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
                    <a href="{{ route('site.fonctionnalites') }}" class="{{ $BC }}">{{ __('Voir les fonctionnalités') }}</a>
                </div>

                <dl data-stagger="120" class="mt-12 grid max-w-xl grid-cols-3 gap-6">
                    @foreach ([['8', __('modules, de l\'inscription au diplôme')], ['4', __('espaces : direction, comptabilité, enseignants, familles')], ['2', __('façons d\'y accéder : le site et l\'application mobile')]] as [$chiffre, $texte])
                        <div data-reveal data-delai="850" class="flex flex-col gap-2 border-l border-gray-300 pl-4 dark:border-white/15">
                            <dt class="text-4xl font-semibold tracking-tight sm:text-5xl">{{ $chiffre }}</dt>
                            <dd class="text-xs leading-snug text-gray-500 dark:text-gray-400 sm:text-sm">{{ $texte }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Téléphone penché qui flotte, avec des notifications autour (exemple fictif) --}}
            <div aria-hidden="true" class="relative mx-auto w-full max-w-sm lg:col-span-5 lg:max-w-none">
                <div class="absolute inset-x-6 inset-y-10 bg-primary-100 dark:bg-primary-500/10 lg:hidden"></div>
                <div data-scroll class="flotte relative" style="--vitesse: 70px">
                    <div data-reveal="scale" data-delai="350" class="mx-auto w-[260px] sm:w-[290px]">
                        <div class="flotte-doux">
                            <div class="rotate-[9deg] rounded-[2.8rem] bg-gray-950 p-2.5 shadow-[0_40px_80px_-30px_rgb(15_23_42/.55)] ring-1 ring-white/10">
                                <div class="overflow-hidden rounded-[2.3rem] bg-white dark:bg-gray-900">
                                    <div class="flex items-center justify-between px-6 pt-3 text-[10px] font-semibold text-gray-900 dark:text-white"><span>9:41</span><span class="h-5 w-20 rounded-full bg-gray-950"></span><span>100 %</span></div>
                                    <div class="mx-3 mt-3 bg-primary-600 p-4 text-white">
                                        <p class="text-[10px] uppercase tracking-widest text-white/70">{{ __('Bulletin · 1er trimestre') }}</p>
                                        <p class="mt-2 text-3xl font-semibold">14,25<span class="text-base text-white/70"> / 20</span></p>
                                        <p class="mt-1 text-xs text-white/80">{{ __('Rang : 3e sur 42') }}</p>
                                    </div>
                                    <div data-stagger="90" class="space-y-3 px-4 py-4">
                                        @foreach ([[__('Mathématiques'), 82], [__('Français'), 68], [__('Anglais'), 74], [__('Physique'), 58], [__('Histoire'), 77]] as [$matiere, $valeur])
                                            <div data-reveal="fade" data-delai="900">
                                                <div class="flex justify-between text-[11px] text-gray-600 dark:text-gray-300"><span>{{ $matiere }}</span><span class="font-semibold text-gray-900 dark:text-white">{{ number_format($valeur / 5, 2, ',', '') }}</span></div>
                                                <div class="mt-1 h-1.5 bg-gray-100 dark:bg-white/10"><div class="remplit h-full bg-primary-500" style="width: {{ $valeur }}%"></div></div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="flex justify-around border-t border-gray-100 px-4 py-3 text-gray-400 dark:border-white/10">
                                        @foreach (['notes', 'absences', 'finances', 'parcours'] as $i => $icone)
                                            <x-site.icone :nom="$icone" class="h-5 w-5 {{ $i === 0 ? 'text-primary-600' : '' }}" />
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @foreach ([
                    ['finances', __('Paiement reçu'), __('Reçu envoyé à la famille'), '-left-2 top-2 sm:-left-16 lg:-left-20', '50px', 1100],
                    ['absences', __('Absence justifiée'), __('Par le parent, à 7 h 52'), 'right-0 top-[55%] xl:-right-6', '110px', 1300],
                    ['cours', __('Nouveau cours'), __('Chapitre 4 publié'), '-bottom-4 left-0 sm:-left-12', '30px', 1500],
                ] as [$icone, $titre, $texte, $place, $vitesse, $delai])
                    <div data-scroll class="flotte absolute {{ $place }} z-10" style="--vitesse: {{ $vitesse }}">
                        <div data-reveal="scale" data-delai="{{ $delai }}" class="flex items-center gap-3 bg-white/95 p-3 pr-5 shadow-xl shadow-gray-900/10 ring-1 ring-gray-900/5 backdrop-blur dark:bg-gray-900/95 dark:ring-white/10">
                            <span class="flex h-9 w-9 items-center justify-center bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone :nom="$icone" class="h-5 w-5" /></span>
                            <span><span class="block text-sm font-semibold">{{ $titre }}</span><span class="block text-xs text-gray-500 dark:text-gray-400">{{ $texte }}</span></span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ RUBAN DES MODULES ============ --}}
    <section aria-label="{{ __('Modules') }}" class="overflow-hidden border-y border-gray-950 bg-gray-950 py-6 text-white dark:border-white/10">
        <div class="ruban" style="--duree: 45s">
            @foreach ([0, 1] as $copie)
                <ul class="flex flex-shrink-0 items-center" @if($copie) aria-hidden="true" @endif>
                    @foreach ($modules as $module)
                        <li class="flex items-center gap-10 pr-10 text-2xl font-medium tracking-tight sm:text-3xl">{{ $module }}<span class="text-primary-400">✦</span></li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </section>

    {{-- ============ AVANT / AVEC ============ --}}
    <section x-data="{ avec: false }" data-vu @vu="setTimeout(() => avec = true, 1600)" class="py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-10 lg:flex-row lg:items-end">
                <h2 data-split class="max-w-3xl text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl">{{ __('Moins de papier. Moins d\'erreurs. Plus de temps pour les élèves.') }}</h2>
                <div data-reveal role="group" aria-label="{{ __('Comparer') }}" class="relative inline-grid flex-shrink-0 grid-cols-2 border border-gray-950 p-1 text-sm font-semibold dark:border-white">
                    <span aria-hidden="true" class="absolute inset-y-1 left-1 w-[calc(50%-.25rem)] bg-gray-950 transition-transform duration-500 ease-[cubic-bezier(.2,.75,.15,1)] dark:bg-white" :class="avec && 'translate-x-full'"></span>
                    <button type="button" @click="avec = false" :aria-pressed="(!avec).toString()" class="relative px-6 py-2.5 transition-colors" :class="avec ? 'text-gray-500' : 'text-white dark:text-gray-950'">{{ __('Avant') }}</button>
                    <button type="button" @click="avec = true" :aria-pressed="avec.toString()" class="relative px-6 py-2.5 transition-colors" :class="avec ? 'text-white dark:text-gray-950' : 'text-gray-500'">{{ __('Avec GEST\'PARC') }}</button>
                </div>
            </div>

            <div data-stagger="110" class="mt-16 grid border-l border-t border-gray-200 dark:border-white/10 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($problemes as $i => [$icone, $titre, $avant, $apres])
                    <article data-reveal data-spotlight class="flex min-h-[16rem] flex-col border-b border-r border-gray-200 p-8 dark:border-white/10">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-400">0{{ $i + 1 }}</span>
                            <span class="flex h-11 w-11 items-center justify-center transition-colors duration-500" :class="avec ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-500 dark:bg-white/5'"><x-site.icone :nom="$icone" class="h-5 w-5" /></span>
                        </div>
                        <h3 class="mt-auto pt-10 text-2xl font-semibold tracking-tight">{{ $titre }}</h3>
                        <div class="mt-3 grid text-sm leading-relaxed [&>p]:col-start-1 [&>p]:row-start-1">
                            <p class="text-gray-500 transition duration-500 dark:text-gray-400" :class="avec && 'opacity-0 -translate-y-2'">{{ $avant }}</p>
                            <p x-cloak class="text-gray-800 transition duration-500 dark:text-gray-200" :class="avec ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-2'">{{ $apres }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ MODULES EN MOSAÏQUE ============ --}}
    <section class="bg-gray-50 py-28 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div>
                    <p data-reveal class="text-sm font-medium uppercase tracking-[0.2em] text-primary-700 dark:text-primary-300">{{ __('Fonctionnalités') }}</p>
                    <h2 data-split class="mt-4 max-w-2xl text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl">{{ __('Un élève inscrit une fois se retrouve partout.') }}</h2>
                </div>
                <a data-reveal href="{{ route('site.fonctionnalites') }}" class="group inline-flex items-center gap-2 text-sm font-semibold">{{ __('Toutes les fonctionnalités') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>

            <div class="mt-16 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                {{-- Grande carte : notes et bulletins --}}
                <article data-reveal data-spotlight class="flex flex-col justify-between overflow-hidden bg-white p-8 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10 sm:col-span-2 lg:col-span-4 lg:row-span-2">
                    <div>
                        <x-site.icone nom="notes" class="h-7 w-7 text-primary-600 dark:text-primary-400" />
                        <h3 class="mt-6 text-3xl font-semibold tracking-tight">{{ __('Notes et bulletins') }}</h3>
                        <p class="mt-3 max-w-md text-gray-600 dark:text-gray-400">{{ __('Évaluations, saisie rapide ou import Excel, moyennes avec coefficients, rangs, bulletins prêts à imprimer et tableau d\'honneur.') }}</p>
                    </div>
                    <div aria-hidden="true" data-reveal="fade" class="mt-12 flex h-48 items-end gap-3">
                        @foreach ([42, 58, 50, 72, 64, 88, 76, 94, 70, 84] as $i => $h)
                            <div class="monte flex-1 {{ $i === 7 ? 'bg-primary-600' : 'bg-primary-200 dark:bg-primary-500/30' }}" style="height: {{ $h }}%; --delai: {{ $i * 70 }}ms"></div>
                        @endforeach
                    </div>
                </article>

                @foreach ([
                    ['finances', __('Paiements'), __('Échéances, reçus, retards et relances.')],
                    ['absences', __('Absences'), __('Appel par classe, justification par les parents.')],
                    ['cours', __('Cours en ligne'), __('Des cours en PDF, lus sur le mobile.')],
                    ['horloge', __('Emplois du temps'), __('Par classe et par enseignant.')],
                    ['message', __('Messages'), __('À une classe, aux parents ou à tous.')],
                    ['eleves', __('Inscriptions'), __('Dossiers, matricules et réinscriptions.')],
                    ['export', __('Exports'), __('Listes et relevés en PDF ou Excel.')],
                    ['mobile', __('Application mobile'), __('Pour élèves, parents et enseignants.')],
                ] as $i => [$icone, $titre, $texte])
                    <article data-reveal data-delai="{{ ($i % 4) * 90 }}" data-spotlight class="group bg-white p-7 ring-1 ring-gray-200 transition duration-500 hover:-translate-y-1 dark:bg-gray-900 dark:ring-white/10 lg:col-span-2">
                        <x-site.icone :nom="$icone" class="h-6 w-6 text-primary-600 transition duration-500 group-hover:scale-110 dark:text-primary-400" />
                        <h3 class="mt-5 text-lg font-semibold">{{ $titre }}</h3>
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ PARCOURS : FRISE QUI SE REMPLIT ============ --}}
    <section class="relative overflow-hidden bg-[#0b0f17] py-28 text-white">
        <div aria-hidden="true" class="aurore opacity-60"><span></span><span></span><span></span></div>
        <div class="relative mx-auto grid max-w-7xl gap-16 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div class="lg:sticky lg:top-32 lg:self-start">
                <p data-reveal class="text-sm font-medium uppercase tracking-[0.2em] text-primary-300">{{ __('Ce qui nous distingue') }}</p>
                <h2 data-split class="mt-4 text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl">{{ __('Le parcours de l\'élève ne se perd plus.') }}</h2>
                <p data-reveal class="mt-6 max-w-lg text-lg leading-relaxed text-white/70">{{ __('Un logiciel de gestion s\'occupe de l\'année en cours. GEST\'PARC garde aussi l\'histoire de chaque élève : ses classes, ses moyennes et les décisions de chaque fin d\'année, depuis son arrivée.') }}</p>
                <a data-reveal href="{{ route('site.parcours') }}" class="group mt-10 inline-flex items-center gap-2 bg-white px-6 py-3.5 text-sm font-semibold text-gray-950 transition hover:bg-primary-200">{{ __('Découvrir le parcours scolaire') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>

            <ol aria-label="{{ __('Exemple fictif de parcours') }}" data-scroll class="relative space-y-6 pl-12">
                <span aria-hidden="true" class="absolute bottom-4 left-[0.9rem] top-4 w-px bg-white/15"></span>
                <span aria-hidden="true" class="ligne-parcours absolute bottom-4 left-[0.9rem] top-4 w-px bg-gradient-to-b from-primary-300 to-primary-500"></span>
                @foreach ([['6e', '2021-2022', '12,40', __('Admis')], ['5e', '2022-2023', '13,15', __('Admis')], ['4e', '2023-2024', '9,20', __('Redouble')], ['4e', '2024-2025', '11,80', __('Admis')], ['3e', '2025-2026', '14,05', __('Admis')]] as [$classe, $annee, $moyenne, $decision])
                    <li data-reveal="left" class="relative">
                        <span aria-hidden="true" class="absolute -left-12 top-5 flex h-7 w-7 items-center justify-center rounded-full border border-primary-300 bg-[#0b0f17]"><span class="h-2 w-2 rounded-full {{ $decision === __('Redouble') ? 'bg-amber-400' : 'bg-primary-300' }}"></span></span>
                        <div class="grid grid-cols-[auto_1fr_auto] items-center gap-6 border border-white/10 bg-white/[0.04] p-6 backdrop-blur transition hover:border-white/25">
                            <span class="text-4xl font-semibold tracking-tight">{{ $classe }}</span>
                            <span><span class="block text-sm text-white/50">{{ $annee }}</span><span class="block text-lg font-medium">{{ $moyenne }} / 20</span></span>
                            <span class="text-sm font-medium {{ $decision === __('Redouble') ? 'text-amber-300' : 'text-emerald-300' }}">{{ $decision }}</span>
                        </div>
                    </li>
                @endforeach
                <li data-reveal class="text-xs text-white/40">{{ __('Exemple fictif') }}</li>
            </ol>
        </div>
    </section>

    {{-- ============ UN ESPACE POUR CHACUN : ONGLETS ============ --}}
    <section x-data="{ onglet: 0 }" class="py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 data-split class="max-w-3xl text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl">{{ __('Un espace pour chacun. Chacun voit ce qui le concerne.') }}</h2>

            <div data-reveal role="tablist" aria-label="{{ __('Espaces') }}" class="mt-14 grid grid-cols-2 border-b border-gray-200 dark:border-white/10 sm:grid-cols-4">
                @foreach ($espaces as $i => [$icone, $qui])
                    <button type="button" role="tab" id="onglet-{{ $i }}" aria-controls="panneau-{{ $i }}" :aria-selected="(onglet === {{ $i }}).toString()" @click="onglet = {{ $i }}"
                            class="relative flex items-center gap-3 px-2 py-5 text-left text-lg font-semibold transition-colors" :class="onglet === {{ $i }} ? 'text-gray-950 dark:text-white' : 'text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'">
                        <x-site.icone :nom="$icone" class="h-5 w-5" />{{ $qui }}
                        <span aria-hidden="true" class="absolute inset-x-0 -bottom-px h-0.5 origin-left bg-primary-600 transition-transform duration-500" :class="onglet === {{ $i }} ? 'scale-x-100' : 'scale-x-0'"></span>
                    </button>
                @endforeach
            </div>

            <div class="mt-12 grid">
                @foreach ($espaces as $i => [$icone, $qui, $ou, $texte, $points])
                    <div role="tabpanel" id="panneau-{{ $i }}" aria-labelledby="onglet-{{ $i }}" x-show="onglet === {{ $i }}" @if($i) x-cloak @endif
                         x-transition:enter="transition duration-700 ease-[cubic-bezier(.2,.75,.15,1)]" x-transition:enter-start="opacity-0 translate-y-6" x-transition:enter-end="opacity-100 translate-y-0"
                         class="col-start-1 row-start-1 grid gap-10 lg:grid-cols-2">
                        <div>
                            <p class="text-sm font-medium uppercase tracking-[0.2em] text-primary-700 dark:text-primary-300">{{ $ou }}</p>
                            <p class="mt-4 text-3xl font-medium leading-snug tracking-tight">{{ $texte }}</p>
                        </div>
                        <ul class="grid gap-px bg-gray-200 dark:bg-white/10 sm:grid-cols-2">
                            @foreach ($points as $point)
                                <li class="flex items-center gap-3 bg-white p-6 font-medium dark:bg-[#07090d]"><x-site.icone nom="coche" class="h-5 w-5 text-primary-600 dark:text-primary-400" />{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ ADAPTÉ À VOTRE ÉCOLE : DEUX RUBANS ============ --}}
    <section class="overflow-hidden border-y border-gray-100 bg-gray-50 py-24 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
            <x-site.icone nom="globe" class="mx-auto h-8 w-8 text-primary-600 dark:text-primary-400" />
            <h2 data-split class="mx-auto mt-6 max-w-3xl text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl">{{ __('GEST\'PARC s\'adapte à votre école. Pas l\'inverse.') }}</h2>
            <p data-reveal class="mx-auto mt-6 max-w-2xl text-lg text-gray-600 dark:text-gray-300">{{ __('Chaque pays et chaque école a sa façon de noter et d\'organiser l\'année : les moyennes, les décisions de passage et les bulletins suivent vos réglages.') }}</p>
        </div>
        <div aria-hidden="true" class="fondu-cotes mt-14 space-y-4">
            @foreach ([['', '50s'], ['inverse', '60s']] as [$sens, $duree])
                <div class="ruban {{ $sens }}" style="--duree: {{ $duree }}">
                    @foreach ([0, 1] as $copie)
                        <div class="flex flex-shrink-0 gap-4 pr-4">
                            @foreach ($sens ? array_reverse($reglages) : $reglages as $reglage)
                                <span class="flex items-center gap-2 whitespace-nowrap border border-gray-200 bg-white px-6 py-4 text-base font-medium dark:border-white/10 dark:bg-gray-900"><x-site.icone nom="reglages" class="h-4 w-4 text-primary-600 dark:text-primary-400" />{{ $reglage }}</span>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ APPLICATION MOBILE ============ --}}
    <section class="py-28">
        <div class="mx-auto grid max-w-7xl items-center gap-16 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div aria-hidden="true" class="relative order-2 mx-auto lg:order-1">
                <div data-reveal="panneau" class="absolute inset-x-[-2rem] inset-y-12"><span class="block h-full w-full bg-primary-100 dark:bg-primary-500/10"></span></div>
                <div class="flotte-doux relative w-[250px] rounded-[2.6rem] bg-gray-950 p-2.5 shadow-2xl">
                    <div class="space-y-3 overflow-hidden rounded-[2.1rem] bg-gray-50 p-4 pt-10 dark:bg-gray-900">
                        <p class="text-xs font-semibold text-gray-500">{{ __('Notifications') }}</p>
                        @foreach ([['notes', __('Nouvelle note'), __('Mathématiques : 16 / 20')], ['absences', __('Absence signalée'), __('Lundi, 2e heure')], ['finances', __('Paiement reçu'), __('Tranche 2 réglée')], ['cours', __('Nouveau cours'), __('SVT : la cellule')], ['document', __('Bulletin disponible'), __('1er trimestre')]] as $i => [$icone, $titre, $texte])
                            <div data-reveal="right" data-delai="{{ 200 + $i * 220 }}" class="flex items-center gap-3 bg-white p-3 shadow-sm dark:bg-gray-800">
                                <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center bg-primary-600 text-white"><x-site.icone :nom="$icone" class="h-4 w-4" /></span>
                                <span class="min-w-0"><span class="block truncate text-xs font-semibold">{{ $titre }}</span><span class="block truncate text-[11px] text-gray-500">{{ $texte }}</span></span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="order-1 lg:order-2">
                <p data-reveal class="text-sm font-medium uppercase tracking-[0.2em] text-primary-700 dark:text-primary-300">{{ __('Application mobile') }}</p>
                <h2 data-split class="mt-4 text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl">{{ __('Les familles suivent tout, en temps réel.') }}</h2>
                <p data-reveal class="mt-6 max-w-lg text-lg leading-relaxed text-gray-600 dark:text-gray-300">{{ __('Notes, bulletins, absences, emploi du temps, paiements, cours et parcours. Un parent qui a plusieurs enfants les retrouve tous dans le même compte.') }}</p>
                <a data-reveal href="{{ route('application-mobile') }}" class="{{ $B }} mt-10">{{ __('Obtenir l\'application') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
            </div>
        </div>
    </section>

    {{-- ============ COMMENT DÉMARRER : LIGNE QUI SE TRACE ============ --}}
    <section class="border-t border-gray-100 py-28 dark:border-white/10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 data-split class="text-4xl font-semibold tracking-tight sm:text-6xl">{{ __('Démarrer en quatre étapes.') }}</h2>
            <div data-reveal="fade" class="relative mt-16">
                <span aria-hidden="true" class="remplit absolute left-0 right-0 top-6 hidden h-px bg-gray-950 dark:bg-white md:block"></span>
                <ol data-stagger="180" class="relative grid gap-10 md:grid-cols-4">
                    @foreach ($etapes as $i => [$titre, $texte])
                        <li data-reveal>
                            <span class="flex h-12 w-12 items-center justify-center bg-gray-950 text-lg font-semibold text-white dark:bg-white dark:text-gray-950">{{ $i + 1 }}</span>
                            <h3 class="mt-6 text-xl font-semibold">{{ $titre }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- ============ QUESTIONS ============ --}}
    <section class="bg-gray-50 py-28 dark:bg-white/[0.02]">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-[1fr_1.6fr] lg:px-8">
            <h2 data-split class="text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl">{{ __('Questions fréquentes') }}</h2>
            <div data-stagger="70" x-data="{ ouverte: null }" class="border-t border-gray-300 dark:border-white/15">
                @foreach ($questions as $i => [$question, $reponse])
                    <div data-reveal class="border-b border-gray-300 dark:border-white/15">
                        <h3>
                            <button type="button" @click="ouverte = ouverte === {{ $i }} ? null : {{ $i }}" :aria-expanded="(ouverte === {{ $i }}).toString()" aria-controls="reponse-{{ $i }}"
                                    class="flex w-full items-center justify-between gap-6 py-6 text-left text-lg font-medium">
                                {{ $question }}
                                <span aria-hidden="true" class="relative h-5 w-5 flex-shrink-0">
                                    <span class="absolute inset-x-0 top-1/2 h-px bg-current"></span>
                                    <span class="absolute inset-y-0 left-1/2 w-px bg-current transition-transform duration-500" :class="ouverte === {{ $i }} && 'rotate-90 scale-0'"></span>
                                </span>
                            </button>
                        </h3>
                        <div id="reponse-{{ $i }}" class="repli" :class="ouverte === {{ $i }} && 'ouvert'">
                            <div><p class="max-w-2xl pb-6 text-gray-600 dark:text-gray-400">{{ $reponse }}</p></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <x-site.appel />
@endsection
