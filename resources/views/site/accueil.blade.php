@extends('layouts.site')
@section('description', __('GEST\'PARC réunit la gestion de l\'école et le suivi du parcours de chaque élève : inscriptions, notes, bulletins, absences, emplois du temps, paiements et application mobile pour les familles.'))

@php
    $problemes = [
        ['notes', __('Bulletins faits à la main'), __('Des soirées à recopier des notes et calculer des moyennes, avec des erreurs qui fâchent les familles.'), __('Les moyennes, les rangs et les bulletins sont calculés tout seuls, prêts à imprimer.')],
        ['finances', __('Frais de scolarité mal suivis'), __('Des cahiers de caisse, des reçus perdus et des retards découverts trop tard.'), __('Chaque paiement a son reçu, les retards sont listés et les familles relancées.')],
        ['message', __('Parents peu informés'), __('Les familles apprennent les absences et les mauvaises notes au moment du bulletin.'), __('Les parents suivent notes, absences et paiements sur leur téléphone.')],
        ['parcours', __('Dossiers qui se perdent'), __('Quand un élève change de classe ou d\'école, son historique disparaît avec les papiers.'), __('Le parcours de l\'élève est gardé d\'une année à l\'autre, avec livret et certificats.')],
    ];
    $modules = [
        ['eleves', __('Élèves et inscriptions'), __('Dossiers complets, matricule unique, inscriptions, réinscriptions et liens avec les parents.')],
        ['notes', __('Notes et bulletins'), __('Évaluations, saisie rapide ou import Excel, moyennes, rangs, bulletins et tableau d\'honneur.')],
        ['absences', __('Absences'), __('Appel par classe, justification par les parents et suivi par élève.')],
        ['horloge', __('Emplois du temps'), __('Par classe et par enseignant, avec les salles et les horaires.')],
        ['finances', __('Paiements'), __('Frais par classe ou par niveau, échéances, reçus, retards et relances.')],
        ['cours', __('Cours en ligne'), __('Les enseignants publient leurs cours en PDF, les élèves les lisent sur le mobile.')],
        ['message', __('Messages'), __('Informations envoyées aux familles et aux enseignants depuis l\'école.')],
        ['export', __('Exports'), __('Listes, relevés et journaux en PDF ou Excel en un clic.')],
    ];
    $espaces = [
        ['ecole', __('Direction et secrétariat'), __('Sur le site'), __('Toute l\'école : élèves, classes, enseignants, notes, décisions de fin d\'année, messages et réglages.')],
        ['finances', __('Comptabilité'), __('Sur le site'), __('Tarifs, encaissements, reçus, retards de paiement, relances et journal de caisse.')],
        ['notes', __('Enseignants'), __('Sur le site et le mobile'), __('Leurs classes, leurs évaluations, la saisie des notes, l\'appel et leurs cours.')],
        ['mobile', __('Élèves et parents'), __('Sur l\'application mobile'), __('Notes, bulletins, absences, emploi du temps, paiements, cours et parcours.')],
    ];
    $reglages = [
        __('Trimestres ou semestres'),
        __('Note maximale : sur 20, sur 10 ou autre'),
        __('Note de passage en classe supérieure'),
        __('Monnaie de l\'école'),
        __('Logo et couleur de l\'école'),
        __('Préfixe des matricules'),
    ];
    $etapes = [
        [__('Démonstration'), __('Nous vous montrons l\'application et nous parlons de l\'organisation de votre école.')],
        [__('Ouverture de votre espace'), __('Votre école reçoit son espace, avec son logo, sa couleur et ses réglages.')],
        [__('Mise en place'), __('Année scolaire, classes, matières, enseignants et élèves : nous vous guidons pas à pas.')],
        [__('Démarrage'), __('Le personnel reçoit ses accès, les familles téléchargent l\'application mobile.')],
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
    {{-- Accroche --}}
    <section class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-[36rem] bg-gradient-to-b from-primary-50 to-transparent dark:from-primary-500/10"></div>
        <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
            <div>
                <p class="inline-flex rounded-full border border-primary-200 bg-white px-3 py-1 text-xs font-medium text-primary-700 dark:border-primary-400/30 dark:bg-white/5 dark:text-primary-300">{{ __('Gestion scolaire et suivi du parcours') }}</p>
                <h1 class="mt-5 text-4xl font-bold leading-tight tracking-tight sm:text-5xl">
                    {{ __('Gérez votre école') }}<br class="hidden sm:block">
                    <span class="text-primary-600 dark:text-primary-400">{{ __('et suivez le parcours de chaque élève.') }}</span>
                </h1>
                <p class="mt-5 max-w-xl text-lg text-gray-600 dark:text-gray-300">
                    {{ __('Inscriptions, notes, bulletins, absences, emplois du temps et paiements au même endroit. La direction, la comptabilité et les enseignants travaillent ensemble, et les familles suivent tout depuis leur téléphone.') }}
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('site.demo') }}" class="{{ \App\Support\Ui::bouton('principal') }}">{{ __('Demander une démo') }}</a>
                    <a href="{{ route('site.fonctionnalites') }}" class="{{ \App\Support\Ui::bouton('secondaire') }}">{{ __('Voir les fonctionnalités') }}</a>
                </div>
                <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-600 dark:text-gray-400">
                    @foreach ([__('Rien à installer'), __('Application mobile pour les familles'), __('Adapté aux règles de votre école')] as $point)
                        <li class="flex items-center gap-2"><x-site.icone nom="coche" class="h-4 w-4 text-primary-600 dark:text-primary-400" />{{ $point }}</li>
                    @endforeach
                </ul>
            </div>

            {{-- Illustration de l'interface (sans données réelles) --}}
            <div aria-hidden="true" class="relative hidden lg:block">
                <div class="rounded-3xl border border-gray-200 bg-gray-100 p-3 shadow-xl shadow-primary-900/5 dark:border-white/10 dark:bg-white/5">
                    <div class="flex gap-3">
                        <div class="w-36 space-y-2 rounded-2xl bg-white p-3 dark:bg-gray-900">
                            <div class="mb-4 h-7 w-7 rounded-lg bg-primary-600"></div>
                            @foreach ([1, 0, 0, 0, 0, 0, 0] as $actif)
                                <div class="h-2.5 rounded-full {{ $actif ? 'bg-primary-200 dark:bg-primary-500/40' : 'bg-gray-100 dark:bg-white/10' }}"></div>
                            @endforeach
                        </div>
                        <div class="flex-1 space-y-3">
                            <div class="h-10 rounded-2xl bg-white dark:bg-gray-900"></div>
                            <div class="grid grid-cols-3 gap-3">
                                <div class="h-20 rounded-2xl bg-gradient-to-br from-primary-600 to-primary-800"></div>
                                <div class="h-20 rounded-2xl bg-white dark:bg-gray-900"></div>
                                <div class="h-20 rounded-2xl bg-white dark:bg-gray-900"></div>
                            </div>
                            <div class="flex h-36 items-end gap-2 rounded-2xl bg-white p-4 dark:bg-gray-900">
                                @foreach ([55, 80, 65, 90, 70, 85, 75] as $h)
                                    <div class="flex-1 rounded-full bg-primary-500/70" style="height: {{ $h }}%"></div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="absolute -bottom-8 -left-8 w-40 rounded-[2rem] border-4 border-gray-900 bg-white p-2 shadow-2xl dark:border-gray-700 dark:bg-gray-900">
                    <div class="space-y-2 rounded-[1.4rem] bg-gray-50 p-2.5 dark:bg-white/5">
                        <div class="h-12 rounded-xl bg-gradient-to-br from-primary-500 to-primary-700"></div>
                        <div class="h-6 rounded-lg bg-white dark:bg-gray-800"></div>
                        <div class="h-6 rounded-lg bg-white dark:bg-gray-800"></div>
                        <div class="h-6 rounded-lg bg-white dark:bg-gray-800"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Les problèmes que nous réglons --}}
    <section class="border-t border-gray-100 py-20 dark:border-white/10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-bold tracking-tight">{{ __('Moins de papier, moins d\'erreurs, plus de temps pour les élèves') }}</h2>
                <p class="mt-3 text-gray-600 dark:text-gray-300">{{ __('Ce que GEST\'PARC change au quotidien dans une école.') }}</p>
            </div>
            <div class="mt-10 grid gap-4 md:grid-cols-2">
                @foreach ($problemes as [$icone, $titre, $avant, $apres])
                    <div class="rounded-2xl border border-gray-200 p-6 dark:border-white/10">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone :nom="$icone" class="h-5 w-5" /></span>
                            <h3 class="font-semibold">{{ $titre }}</h3>
                        </div>
                        <p class="mt-4 text-sm text-gray-500 dark:text-gray-400"><span class="font-medium text-gray-700 dark:text-gray-300">{{ __('Avant :') }}</span> {{ $avant }}</p>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400"><span class="font-medium text-primary-700 dark:text-primary-300">{{ __('Avec GEST\'PARC :') }}</span> {{ $apres }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Fonctionnalités --}}
    <section class="border-t border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div class="max-w-2xl">
                    <h2 class="text-3xl font-bold tracking-tight">{{ __('Tout ce dont l\'école a besoin') }}</h2>
                    <p class="mt-3 text-gray-600 dark:text-gray-300">{{ __('Des modules qui partagent les mêmes données : un élève inscrit une fois se retrouve partout.') }}</p>
                </div>
                <a href="{{ route('site.fonctionnalites') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-primary-700 hover:underline dark:text-primary-300">{{ __('Toutes les fonctionnalités') }} <x-site.icone nom="fleche" class="h-4 w-4" /></a>
            </div>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($modules as [$icone, $titre, $texte])
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-white/10 dark:bg-gray-900">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone :nom="$icone" /></span>
                        <h3 class="mt-4 font-semibold">{{ $titre }}</h3>
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Point fort : le parcours --}}
    <section class="py-20">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-primary-700 dark:text-primary-300">{{ __('Ce qui nous distingue') }}</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight">{{ __('Le parcours de l\'élève ne se perd plus') }}</h2>
                <p class="mt-4 text-gray-600 dark:text-gray-300">{{ __('Un logiciel de gestion s\'occupe de l\'année en cours. GEST\'PARC garde aussi l\'histoire de chaque élève : ses classes, ses moyennes et les décisions de chaque fin d\'année, depuis son arrivée.') }}</p>
                <ul class="mt-6 space-y-3 text-sm">
                    @foreach ([__('Décisions de fin d\'année : admis, redouble, exclu ou orienté'), __('Livret de parcours imprimable, année après année'), __('Certificats de scolarité en un clic'), __('Écoles fréquentées avant l\'arrivée de l\'élève'), __('Consultable par l\'élève et ses parents sur le mobile')] as $point)
                        <li class="flex gap-3"><x-site.icone nom="coche" class="mt-0.5 h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
                <a href="{{ route('site.parcours') }}" class="{{ \App\Support\Ui::bouton('secondaire') }} mt-8">{{ __('Découvrir le parcours scolaire') }}</a>
            </div>
            <div aria-hidden="true" class="rounded-3xl border border-gray-200 bg-gray-50 p-6 dark:border-white/10 dark:bg-white/[0.03]">
                @foreach ([['6e', '12,40', __('Admis')], ['5e', '13,15', __('Admis')], ['4e', '9,20', __('Redouble')], ['4e', '11,80', __('Admis')], ['3e', '14,05', __('Admis')]] as $i => [$classe, $moyenne, $decision])
                    <div class="flex items-center gap-4 {{ $i ? 'mt-3' : '' }}">
                        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full {{ $decision === __('Redouble') ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-primary-100 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300' }} text-sm font-semibold">{{ $classe }}</span>
                        <div class="flex flex-1 items-center justify-between rounded-xl bg-white px-4 py-3 text-sm shadow-sm dark:bg-gray-900">
                            <span class="text-gray-500 dark:text-gray-400">{{ 2021 + $i }}-{{ 2022 + $i }}</span>
                            <span class="font-semibold">{{ $moyenne }} / 20</span>
                            <span class="{{ $decision === __('Redouble') ? 'text-amber-700 dark:text-amber-300' : 'text-green-700 dark:text-green-400' }}">{{ $decision }}</span>
                        </div>
                    </div>
                @endforeach
                <p class="mt-4 text-center text-xs text-gray-400">{{ __('Exemple fictif') }}</p>
            </div>
        </div>
    </section>

    {{-- Un espace pour chacun --}}
    <section class="border-t border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 class="text-3xl font-bold tracking-tight">{{ __('Un espace pour chacun') }}</h2>
            <p class="mt-3 max-w-2xl text-gray-600 dark:text-gray-300">{{ __('Chacun voit seulement ce qui le concerne.') }}</p>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($espaces as [$icone, $qui, $ou, $texte])
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-white/10 dark:bg-gray-900">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone :nom="$icone" class="h-5 w-5" /></span>
                        <p class="mt-4 text-xs font-medium uppercase tracking-wide text-primary-700 dark:text-primary-300">{{ $ou }}</p>
                        <h3 class="mt-1 text-lg font-semibold">{{ $qui }}</h3>
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Adapté à votre école --}}
    <section class="py-20">
        <div class="mx-auto grid max-w-6xl gap-12 px-4 sm:px-6 lg:grid-cols-2">
            <div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone nom="globe" /></span>
                <h2 class="mt-4 text-3xl font-bold tracking-tight">{{ __('Adapté aux règles de votre école') }}</h2>
                <p class="mt-4 text-gray-600 dark:text-gray-300">{{ __('Chaque pays et chaque école a sa façon de noter et d\'organiser l\'année. GEST\'PARC s\'adapte à vous, pas l\'inverse : les moyennes, les décisions de passage et les bulletins suivent vos réglages.') }}</p>
            </div>
            <ul class="grid gap-3 sm:grid-cols-2">
                @foreach ($reglages as $reglage)
                    <li class="flex items-center gap-3 rounded-2xl border border-gray-200 px-5 py-4 text-sm font-medium dark:border-white/10">
                        <x-site.icone nom="reglages" class="h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" />{{ $reglage }}
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Application mobile --}}
    <section class="px-4 sm:px-6">
        <div class="mx-auto grid max-w-6xl items-center gap-8 rounded-3xl border border-gray-200 bg-gray-50 p-8 dark:border-white/10 dark:bg-white/[0.03] sm:p-12 lg:grid-cols-[1fr_auto]">
            <div class="max-w-2xl">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-600 text-white"><x-site.icone nom="mobile" /></span>
                <h2 class="mt-4 text-2xl font-bold sm:text-3xl">{{ __('Les familles suivent tout sur leur téléphone') }}</h2>
                <p class="mt-3 text-gray-600 dark:text-gray-300">{{ __('Avec l\'application mobile, élèves et parents consultent les notes, les bulletins, les absences, l\'emploi du temps, les paiements, les cours et le parcours. Un parent qui a plusieurs enfants les retrouve tous dans le même compte.') }}</p>
            </div>
            <a href="{{ route('application-mobile') }}" class="{{ \App\Support\Ui::bouton('principal') }}">{{ __('Obtenir l\'application') }}</a>
        </div>
    </section>

    {{-- Comment démarrer --}}
    <section class="py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 class="text-3xl font-bold tracking-tight">{{ __('Comment démarrer') }}</h2>
            <ol class="mt-10 grid gap-4 md:grid-cols-4">
                @foreach ($etapes as $i => [$titre, $texte])
                    <li class="rounded-2xl border border-gray-200 p-6 dark:border-white/10">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-600 text-sm font-bold text-white">{{ $i + 1 }}</span>
                        <h3 class="mt-4 font-semibold">{{ $titre }}</h3>
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Questions fréquentes --}}
    <section class="border-t border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <h2 class="text-3xl font-bold tracking-tight">{{ __('Questions fréquentes') }}</h2>
            <div class="mt-8 divide-y divide-gray-200 rounded-2xl border border-gray-200 bg-white dark:divide-white/10 dark:border-white/10 dark:bg-gray-900">
                @foreach ($questions as [$question, $reponse])
                    <details class="group px-6 py-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <svg class="h-5 w-5 flex-shrink-0 text-gray-400 transition group-open:rotate-45" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        </summary>
                        <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ $reponse }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <x-site.appel />
@endsection
