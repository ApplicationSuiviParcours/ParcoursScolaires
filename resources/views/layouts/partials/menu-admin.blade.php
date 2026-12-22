{{-- Menu de l'administrateur de l'école : groupes rangés par métier --}}
@php
    $icones = [
        'eleves' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
        'enseignants' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'organisation' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        'vie' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'resultats' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'finances' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'communication' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
        'ecole' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    ];

    // [libellé, route, motif(s) de route actif(s)]
    $groupes = [
        'eleves' => ['Élèves', [
            ['Liste des élèves', 'admin.eleves.index', ['admin.eleves.*']],
            ['Inscriptions', 'admin.inscriptions.index', ['admin.inscriptions.*']],
            ['Réinscriptions', 'admin.reinscriptions.index', ['admin.reinscriptions.*']],
            ['Parents', 'admin.parents.index', ['admin.parents.*', 'admin.eleve-parents.*']],
        ]],
        'enseignants' => ['Enseignants', [
            ['Liste des enseignants', 'admin.enseignants.index', ['admin.enseignants.*']],
            ['Affectations aux classes', 'admin.enseignant_matiere_classes.index', ['admin.enseignant_matiere_classes.*']],
            ['Emploi du temps', 'admin.emploi_du_temps.index', ['admin.emploi_du_temps.*']],
        ]],
        'organisation' => ['Organisation scolaire', [
            ['Années scolaires', 'admin.annee_scolaires.index', ['admin.annee_scolaires.*']],
            ['Classes', 'admin.classes.index', ['admin.classes.*']],
            ['Matières', 'admin.matieres.index', ['admin.matieres.*']],
            ['Matières par classe', 'admin.classe_matieres.index', ['admin.classe_matieres.*']],
        ]],
        'vie' => ['Vie scolaire', [
            ['Absences', 'admin.absences.index', ['admin.absences.*', 'admin.absence.*']],
            ['Présences rapides', 'admin.presences_rapides.create', ['admin.presences_rapides.*']],
            ['Cours en ligne', 'admin.cours.index', ['admin.cours.*']],
        ]],
        'resultats' => ['Notes et résultats', [
            ['Évaluations', 'admin.evaluations.index', ['admin.evaluations.*']],
            ['Notes', 'admin.notes.index', ['admin.notes.*']],
            ['Bulletins', 'admin.bulletins.index', ['admin.bulletins.*']],
            ['Décisions de fin d\'année', 'admin.decisions.index', ['admin.decisions.*']],
            ['Tableau d\'honneur', 'admin.tableau_honneur.index', ['admin.tableau_honneur.*']],
        ]],
        'finances' => ['Finances', [
            ['Vue d\'ensemble', 'finances.tableau', ['finances.tableau']],
            ['Situation des élèves', 'finances.eleves', ['finances.eleves*', 'finances.frais.*']],
            ['Retards de paiement', 'finances.retards', ['finances.retards*']],
            ['Journal de caisse', 'finances.journal', ['finances.journal*', 'finances.paiements.*']],
            ['Tarifs', 'finances.tarifs', ['finances.tarifs*', 'finances.types.*']],
        ]],
        'communication' => ['Communication', [
            ['Messages et notifications', 'admin.messages.index', ['admin.messages.*']],
        ]],
        'ecole' => ['Mon établissement', [
            ['Fiche de l\'école', 'admin.etablissement.edit', ['admin.etablissement.*']],
            ['Comptes utilisateurs', 'admin.users.index', ['admin.users.*']],
            ['Journal des actions', 'admin.journal', ['admin.journal']],
        ]],
    ];

    // Le comptable seul ne voit que les finances, sans groupe à déplier
    if (! $user->isAdmin()) {
        $groupes = ['finances' => $groupes['finances']];
    }
@endphp

@if($user->isAdmin())
    @php $actif = request()->routeIs('admin.dashboard'); @endphp
    <a href="{{ route('admin.dashboard') }}" class="nav-link flex items-center space-x-2 sm:space-x-3 px-3 sm:px-4 py-2 sm:py-2.5 text-white rounded-lg sm:rounded-xl group {{ $actif ? 'active bg-white/20' : 'hover:bg-white/10' }}">
        <div class="flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-lg {{ $actif ? 'bg-white/30' : 'bg-white/10' }}">
            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
        </div>
        <span class="flex-1 text-xs sm:text-sm font-medium">Tableau de bord</span>
    </a>
@endif

@foreach($groupes as $cle => [$titre, $liens])
    @php
        $ouvert = collect($liens)->contains(fn ($l) => request()->routeIs(...$l[2]));
    @endphp
    <div x-data="{ open: {{ $ouvert ? 'true' : 'false' }} }">
        <button type="button" @click="open = !open" :aria-expanded="open.toString()"
                class="w-full flex items-center justify-between px-3 sm:px-4 py-2 sm:py-2.5 text-white rounded-lg sm:rounded-xl hover:bg-white/10 transition-colors {{ $ouvert ? 'bg-white/10' : '' }}">
            <span class="flex items-center space-x-2 sm:space-x-3 min-w-0">
                <span class="flex items-center justify-center flex-shrink-0 w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-white/10">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icones[$cle] }}"/></svg>
                </span>
                <span class="font-medium text-xs sm:text-sm truncate">{{ $titre }}</span>
            </span>
            <svg :class="{'rotate-180': open}" class="w-4 h-4 flex-shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open" x-cloak class="pl-12 pr-4 py-1 space-y-0.5">
            @foreach($liens as [$libelle, $route, $motifs])
                @php $actif = request()->routeIs(...$motifs); @endphp
                <a href="{{ route($route) }}" @if($actif) aria-current="page" @endif
                   class="block py-1.5 text-xs sm:text-sm {{ $actif ? 'text-white font-bold' : 'text-blue-100/80 hover:text-white' }}">{{ $libelle }}</a>
            @endforeach
        </div>
    </div>
@endforeach
