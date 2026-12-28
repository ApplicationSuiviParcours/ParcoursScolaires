{{--
    Menu de gauche, le même dessin pour tous les rôles.
    Chaque entrée est soit un lien [libellé, route, motifs actifs, icône],
    soit un groupe ['groupe' => titre, 'icone' => …, 'liens' => [[libellé, route, motifs], …]].
--}}
@php
    $icones = [
        'tableau' => 'M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-3a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z',
        'eleves' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
        'enseignants' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'organisation' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        'calendrier' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'resultats' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'finances' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'messages' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
        'ecole' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        'plus' => 'M12 4v16m8-8H4',
        'formules' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
        'demandes' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'journal' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'classes' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        'evaluations' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        'notes' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        'cours' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        'absences' => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'documents' => 'M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2zm2-9h6m-6 4h6',
        'statistiques' => 'M9 19v-6H5v6h4zm5 0V9h-4v10h4zm5 0V5h-4v14h4z',
    ];

    $entrees = [];

    if ($user?->estSuperAdmin()) {
        $entrees = [
            ['Tableau de bord', 'plateforme.tableau', ['plateforme.tableau'], 'tableau'],
            ['Établissements', 'plateforme.etablissements.index', ['plateforme.etablissements.index', 'plateforme.etablissements.show', 'plateforme.etablissements.edit'], 'ecole'],
            ['Nouvel établissement', 'plateforme.etablissements.create', ['plateforme.etablissements.create'], 'plus'],
            ['Formules', 'plateforme.formules', ['plateforme.formules'], 'formules'],
            ['Demandes de démo', 'plateforme.demandes', ['plateforme.demandes'], 'demandes'],
            ['Journal des actions', 'plateforme.journal', ['plateforme.journal'], 'journal'],
        ];
    } elseif ($user?->isEnseignant()) {
        $entrees = [
            ['Tableau de bord', 'enseignant.dashboard', ['enseignant.dashboard'], 'tableau'],
            ['Mes classes', 'enseignant.classes', ['enseignant.classes*'], 'classes'],
            ['Mes évaluations', 'enseignant.evaluations.index', ['enseignant.evaluations*'], 'evaluations'],
            ['Saisir les notes', 'enseignant.notes.index', ['enseignant.notes*'], 'notes'],
            ['Mes cours', 'enseignant.cours.index', ['enseignant.cours.*'], 'cours'],
            ['Faire l\'appel', 'enseignant.appel.create', ['enseignant.appel.*'], 'absences'],
            ['Absences', 'enseignant.absences.index', ['enseignant.absences*'], 'absences'],
            ['Emploi du temps', 'enseignant.emploi-du-temps', ['enseignant.emploi-du-temps'], 'calendrier'],
            ['Statistiques', 'enseignant.statistiques', ['enseignant.statistiques'], 'statistiques'],
        ];
    }

    if ($user?->isAdmin() || ($user?->isComptable() && ! $user->estSuperAdmin())) {
        $groupes = [
            ['groupe' => 'Élèves', 'icone' => 'eleves', 'liens' => [
                ['Liste des élèves', 'admin.eleves.index', ['admin.eleves.*']],
                ['Inscriptions', 'admin.inscriptions.index', ['admin.inscriptions.*']],
                ['Réinscriptions', 'admin.reinscriptions.index', ['admin.reinscriptions.*']],
                ['Parents', 'admin.parents.index', ['admin.parents.*', 'admin.eleve-parents.*']],
            ]],
            ['groupe' => 'Enseignants', 'icone' => 'enseignants', 'liens' => [
                ['Liste des enseignants', 'admin.enseignants.index', ['admin.enseignants.*']],
                ['Affectations aux classes', 'admin.enseignant_matiere_classes.index', ['admin.enseignant_matiere_classes.*']],
                ['Emploi du temps', 'admin.emploi_du_temps.index', ['admin.emploi_du_temps.*']],
            ]],
            ['groupe' => 'Organisation scolaire', 'icone' => 'organisation', 'liens' => [
                ['Années scolaires', 'admin.annee_scolaires.index', ['admin.annee_scolaires.*']],
                ['Classes', 'admin.classes.index', ['admin.classes.*']],
                ['Matières', 'admin.matieres.index', ['admin.matieres.*']],
                ['Matières par classe', 'admin.classe_matieres.index', ['admin.classe_matieres.*']],
            ]],
            ['groupe' => 'Vie scolaire', 'icone' => 'calendrier', 'liens' => [
                ['Absences', 'admin.absences.index', ['admin.absences.*', 'admin.absence.*']],
                ['Suivi des appels', 'admin.appels.index', ['admin.appels.*']],
                ['Présences rapides', 'admin.presences_rapides.create', ['admin.presences_rapides.*']],
                ['Cours en ligne', 'admin.cours.index', ['admin.cours.*']],
            ]],
            ['groupe' => 'Notes et résultats', 'icone' => 'resultats', 'liens' => [
                ['Évaluations', 'admin.evaluations.index', ['admin.evaluations.*']],
                ['Notes', 'admin.notes.index', ['admin.notes.*']],
                ['Bulletins', 'admin.bulletins.index', ['admin.bulletins.*']],
                ['Décisions de fin d\'année', 'admin.decisions.index', ['admin.decisions.*']],
                ['Tableau d\'honneur', 'admin.tableau_honneur.index', ['admin.tableau_honneur.*']],
            ]],
            ['groupe' => 'Finances', 'icone' => 'finances', 'liens' => [
                ['Vue d\'ensemble', 'finances.tableau', ['finances.tableau']],
                ['Situation des élèves', 'finances.eleves', ['finances.eleves*', 'finances.frais.*']],
                ['Retards de paiement', 'finances.retards', ['finances.retards*']],
                ['Journal de caisse', 'finances.journal', ['finances.journal*', 'finances.paiements.*']],
                ['Tarifs', 'finances.tarifs', ['finances.tarifs*', 'finances.types.*']],
            ]],
            ['groupe' => 'Communication', 'icone' => 'messages', 'liens' => [
                ['Messages et notifications', 'admin.messages.index', ['admin.messages.*']],
            ]],
            ['groupe' => 'Mon établissement', 'icone' => 'ecole', 'liens' => [
                ['Fiche de l\'école', 'admin.etablissement.edit', ['admin.etablissement.*']],
                ['Comptes utilisateurs', 'admin.users.index', ['admin.users.*']],
                ['Journal des actions', 'admin.journal', ['admin.journal']],
            ]],
        ];

        $documents = ['Documents', 'documents.index', ['documents.*'], 'documents'];

        if ($user->isAdmin()) {
            $entrees = array_merge(
                [['Tableau de bord', 'admin.dashboard', ['admin.dashboard'], 'tableau']],
                $entrees ? [['separateur' => 'Administration']] : [],
                array_slice($groupes, 0, 7),
                [$documents],
                array_slice($groupes, 7),
            );
        } else {
            // Le comptable seul : les liens des finances, sans groupe à déplier, puis les documents
            $entrees = array_merge($entrees, array_map(fn ($l) => [...$l, 'finances'], $groupes[5]['liens']), [$documents]);
        }
    }

    // Pastilles : ce qui attend une action, recalculé à chaque page (deux comptages légers)
    $pastilles = [];
    if ($user?->isAdmin() || $user?->isComptable()) {
        $anneeId = $anneeScolaireActive?->id;
        if ($user->isAdmin()) {
            $pastilles['admin.absences.index'] = \App\Models\Absence::where('annee_scolaire_id', $anneeId)->where('justifiee', false)->count();
        }
        $pastilles['finances.retards'] = \App\Models\FraisEleve::query()->enRetard()->where('annee_scolaire_id', $anneeId)->distinct()->count('eleve_id');
    }
    $pastille = fn (?int $n) => $n ? '<span class="ml-auto flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-primary-700 px-1.5 text-[10px] font-semibold text-white dark:bg-primary-500">' . ($n > 99 ? '99+' : $n) . '</span>' : '';

    $classeLien = 'group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors';
    $classeInactif = 'text-gray-500 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white';
    $classeActif = 'font-semibold text-gray-900 dark:text-white';
    $barreActive = '<span class="absolute -left-3 top-1/2 h-7 w-1 -translate-y-1/2 rounded-r-full bg-primary-600 dark:bg-primary-400" aria-hidden="true"></span>';
@endphp

<nav aria-label="Menu principal" class="flex-1 space-y-0.5 overflow-y-auto px-3 pb-4">
    <p class="px-3 pb-2 pt-2 text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Menu</p>
    @foreach($entrees as $entree)
        @if(isset($entree['separateur']))
            <p class="px-3 pb-1 pt-5 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $entree['separateur'] }}</p>
        @elseif(isset($entree['groupe']))
            @php
                $ouvert = collect($entree['liens'])->contains(fn ($l) => request()->routeIs(...$l[2]));
                $totalGroupe = collect($entree['liens'])->sum(fn ($l) => $pastilles[$l[1]] ?? 0);
            @endphp
            <div x-data="{ open: @js($ouvert) }">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()"
                        class="{{ $classeLien }} w-full {{ $ouvert ? 'font-semibold text-gray-900 dark:text-white' : $classeInactif }}">
                    @if($ouvert){!! $barreActive !!}@endif
                    <svg class="h-5 w-5 flex-shrink-0 {{ $ouvert ? 'text-primary-600 dark:text-primary-300' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icones[$entree['icone']] }}"/></svg>
                    <span class="flex-1 truncate text-left">{{ $entree['groupe'] }}</span>
                    <span x-show="!open" class="contents">{!! $pastille($totalGroupe) !!}</span>
                    <svg :class="open && 'rotate-90'" class="h-4 w-4 flex-shrink-0 text-gray-400 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="open" @if(! $ouvert) x-cloak @endif class="ml-[1.375rem] mt-0.5 space-y-0.5 border-l border-gray-200 pl-3 dark:border-white/10">
                    @foreach($entree['liens'] as [$libelle, $route, $motifs])
                        @php $actif = request()->routeIs(...$motifs); @endphp
                        <a href="{{ route($route) }}" @if($actif) aria-current="page" @endif
                           class="flex items-center gap-2 rounded-md px-3 py-1.5 text-sm {{ $actif ? 'bg-primary-50 font-semibold text-primary-700 dark:bg-primary-500/15 dark:text-primary-200' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white' }}"><span class="truncate">{{ $libelle }}</span>{!! $pastille($pastilles[$route] ?? 0) !!}</a>
                    @endforeach
                </div>
            </div>
        @else
            @php [$libelle, $route, $motifs, $icone] = $entree; $actif = request()->routeIs(...$motifs); @endphp
            <a href="{{ route($route) }}" @if($actif) aria-current="page" @endif class="{{ $classeLien }} {{ $actif ? $classeActif : $classeInactif }}">
                @if($actif){!! $barreActive !!}@endif
                <svg class="h-5 w-5 flex-shrink-0 {{ $actif ? 'text-primary-600 dark:text-primary-300' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icones[$icone] }}"/></svg>
                <span class="truncate">{{ $libelle }}</span>
                {!! $pastille($pastilles[$route] ?? 0) !!}
            </a>
        @endif
    @endforeach

    {{-- Général : compte et réglages --}}
    <p class="px-3 pb-2 pt-6 text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Général</p>
    @foreach([['Paramètres', 'settings.index', 'settings.*', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
              ['Mon profil', 'profile.show', 'profile.*', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z']] as [$libelle, $route, $motif, $chemin])
        @php $actif = request()->routeIs($motif); @endphp
        <a href="{{ route($route) }}" @if($actif) aria-current="page" @endif class="{{ $classeLien }} {{ $actif ? $classeActif : $classeInactif }}">
            @if($actif){!! $barreActive !!}@endif
            <svg class="h-5 w-5 flex-shrink-0 {{ $actif ? 'text-primary-600 dark:text-primary-300' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $chemin }}"/></svg>
            <span class="truncate">{{ $libelle }}</span>
        </a>
    @endforeach
    <button type="button" @click="confirmOpen = true" class="{{ $classeLien }} w-full {{ $classeInactif }} hover:!bg-red-50 hover:!text-red-700 dark:hover:!bg-red-500/10 dark:hover:!text-red-300">
        <svg class="h-5 w-5 flex-shrink-0 text-gray-400 group-hover:text-red-600 dark:text-gray-500" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        <span>Se déconnecter</span>
    </button>
</nav>
