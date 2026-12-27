{{--
    Parcours scolaire, page de l'administration. Élèves et parents le voient dans l'application mobile.
    Reçoit : $eleve, $ecole, $seuil, $etapes, $stats.
--}}
@extends('layouts.app')

@section('title', 'Parcours scolaire')

@php
    $admin = true;
    $lienLivret = route('admin.eleves.livret', $eleve);
    $couleurDecision = fn (array $e) => match (true) {
        $e['decision'] === 'admis' => 'bg-green-100 text-green-800',
        in_array($e['decision'], ['redouble', 'abandon'], true) => 'bg-amber-100 text-amber-800',
        in_array($e['decision'], ['exclu'], true) => 'bg-red-100 text-red-800',
        in_array($e['decision'], ['oriente', 'transfere'], true) => 'bg-sky-100 text-sky-800',
        $e['en_cours'] => 'bg-blue-50 text-blue-800',
        default => 'bg-gray-100 text-gray-600',
    };
    $chrono = $etapes->reverse()->values();
@endphp

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h2 class="text-lg sm:text-xl font-semibold leading-tight text-gray-800">
            Parcours scolaire de {{ $eleve->nom_complet }}
        </h2>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $lienLivret }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">
                Livret de parcours (PDF)
            </a>
            @if($admin)
                <a href="{{ route('admin.eleves.show', $eleve) }}" class="inline-flex items-center px-3 py-2 rounded-full font-semibold text-xs uppercase tracking-widest border border-gray-300 bg-white text-gray-700 shadow-sm hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10">
                    Retour au profil
                </a>
            @endif
        </div>
    </div>
@endsection

@section('content')
<div class="">
    <div class="space-y-6">


        {{-- Identité et chiffres clés --}}
        <div class="rounded-2xl shadow p-5 sm:p-8 border-b border-gray-100 bg-white">
            <div class="flex flex-col sm:flex-row items-center gap-5">
                <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl bg-white overflow-hidden flex items-center justify-center flex-shrink-0">
                    @if($eleve->photo)
                        <img src="{{ asset('storage/' . $eleve->photo) }}" alt="{{ $eleve->nom_complet }}" class="w-full h-full object-cover">
                    @else
                        <span class="text-3xl font-bold text-blue-900">{{ mb_substr($eleve->prenom, 0, 1) }}{{ mb_substr($eleve->nom, 0, 1) }}</span>
                    @endif
                </div>
                <div class="text-center sm:text-left min-w-0">
                    <h1 class="text-2xl sm:text-3xl font-extrabold break-words">{{ $eleve->nom_complet }}</h1>
                    <p class="text-gray-500 text-sm mt-1">Matricule {{ $eleve->matricule }}</p>
                    @if($stats['cycles'])
                        <p class="mt-2 text-sm font-semibold">{{ implode(' → ', $stats['cycles']) }}</p>
                    @endif
                </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-6">
                <div class="bg-primary-50 text-primary-700 rounded-xl p-3">
                    <span class="block text-xs text-gray-500 uppercase">Moyenne générale</span>
                    <span class="text-xl font-bold">{{ $stats['moyenne_globale'] !== null ? $ecole->noteAvecMax($stats['moyenne_globale']) : '--' }}</span>
                </div>
                <div class="bg-primary-50 text-primary-700 rounded-xl p-3">
                    <span class="block text-xs text-gray-500 uppercase">Années</span>
                    <span class="text-xl font-bold">{{ $stats['nombre_annees'] }}</span>
                    @if($stats['annees_ailleurs'])<span class="text-xs text-gray-500"> dont {{ $stats['annees_ailleurs'] }} ailleurs</span>@endif
                </div>
                <div class="bg-primary-50 text-primary-700 rounded-xl p-3">
                    <span class="block text-xs text-gray-500 uppercase">Redoublements</span>
                    <span class="text-xl font-bold">{{ $stats['redoublements'] }}</span>
                </div>
                <div class="bg-primary-50 text-primary-700 rounded-xl p-3">
                    <span class="block text-xs text-gray-500 uppercase">Bulletins</span>
                    <span class="text-xl font-bold">{{ $stats['total_bulletins'] }}</span>
                </div>
            </div>
        </div>

        {{-- Évolution de la moyenne annuelle --}}
        @if($chrono->whereNotNull('moyenne')->count() > 1)
            <div class="bg-white rounded-2xl shadow p-5">
                <h3 class="font-bold text-gray-800">Évolution de la moyenne annuelle</h3>
                <p class="text-xs text-gray-500 mb-3">Ligne pointillée : moyenne de passage ({{ $ecole->noteAvecMax($seuil) }})</p>
                <div style="position:relative; height:220px;"><canvas id="graphiqueParcours"></canvas></div>
            </div>
        @endif

        {{-- Années --}}
        <div class="bg-white rounded-2xl shadow">
            <div class="p-5 border-b flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h3 class="font-bold text-gray-800">Année par année</h3>
                @if($admin)
                    <a href="{{ route('admin.decisions.index') }}" class="text-sm font-semibold text-blue-900 hover:underline">Décisions de fin d'année →</a>
                @endif
            </div>

            @forelse($etapes as $e)
                <div class="p-5 border-b last:border-b-0 {{ $e['interne'] ? '' : 'bg-gray-50' }}">
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-3 py-1 text-sm font-bold text-blue-900 bg-blue-50 rounded-full">{{ $e['annee'] }}</span>
                                <span class="text-lg font-bold text-gray-900">{{ $e['classe'] }}</span>
                                @if($e['cycle'])<span class="px-2 py-0.5 text-xs font-semibold rounded bg-indigo-50 text-indigo-700">{{ $e['cycle'] }}</span>@endif
                                @if($e['redoublant'])<span class="px-2 py-0.5 text-xs font-semibold rounded bg-amber-50 text-amber-700">Redoublant</span>@endif
                            </div>
                            <p class="text-sm text-gray-600 mt-1">
                                @if($e['interne'])
                                    {{ $e['ecole'] }}@if($e['date_inscription']) · inscrit le {{ $e['date_inscription']->format('d/m/Y') }}@endif
                                @else
                                    <span class="font-semibold">Autre établissement :</span> {{ $e['ecole'] }}@if($e['ville']), {{ $e['ville'] }}@endif
                                @endif
                            </p>
                        </div>
                        <div class="md:text-right flex-shrink-0">
                            <span class="inline-block px-3 py-1 text-sm font-semibold rounded-full {{ $couleurDecision($e) }}">{{ $e['decision_libelle'] }}</span>
                            @if($e['motif'])<p class="text-xs text-gray-500 mt-1">{{ $e['motif'] }}</p>@endif
                            @if($e['interne'] && !$e['decision_validee'] && !$e['en_cours'] && $admin)
                                <p class="text-xs text-amber-700 mt-1">Décision à valider</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
                        @foreach($e['periodes'] as $libelle => $p)
                            <div class="p-2 rounded-lg bg-gray-50 border">
                                <span class="block text-xs text-gray-500">{{ $libelle }}</span>
                                @if($p && $p['moyenne'] !== null)
                                    <span class="font-bold {{ $p['moyenne'] >= $seuil ? 'text-green-700' : 'text-amber-700' }}">{{ $ecole->note($p['moyenne']) }}</span>
                                    @if($p['rang'])<span class="text-xs text-gray-500"> · {{ $p['rang'] }}{{ $p['rang'] == 1 ? 'er' : 'e' }}@if($p['effectif'])/{{ $p['effectif'] }}@endif</span>@endif
                                @else
                                    <span class="text-gray-400">--</span>
                                @endif
                            </div>
                        @endforeach
                        <div class="p-2 rounded-lg border {{ $e['moyenne'] === null ? 'bg-gray-50' : ($e['moyenne'] >= $seuil ? 'bg-green-50 border-green-200' : 'bg-amber-50 border-amber-200') }}">
                            <span class="block text-xs text-gray-500">Moyenne annuelle</span>
                            <span class="font-bold">{{ $e['moyenne'] !== null ? $ecole->noteAvecMax($e['moyenne']) : '--' }}</span>
                        </div>
                    </div>

                    @if($e['observation'] && !in_array($e['observation'], ['Réinscription'], true))
                        <p class="mt-3 text-sm italic text-gray-600">« {{ $e['observation'] }} »</p>
                    @endif

                    <div class="mt-3 flex flex-wrap gap-2">
                        @if($admin && $e['interne'])
                            <a href="{{ route('admin.bulletins.index', ['eleve_id' => $eleve->id, 'annee_scolaire_id' => $e['annee_id']]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-full bg-primary-600 text-white hover:bg-primary-700">Bulletins</a>
                            <a href="{{ route('admin.decisions.index', ['classe_id' => $e['classe_id'], 'annee_scolaire_id' => $e['annee_id']]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-lg border hover:bg-gray-50">Décision</a>
                        @endif
                        @if($e['certificat'] && $admin)
                            <a href="{{ route('admin.eleves.certificat', ['eleve' => $eleve->id, 'annee_scolaire_id' => $e['annee_id']]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-amber-600 text-white hover:bg-amber-700">Certificat de réussite</a>
                        @endif
                        @if($admin && !$e['interne'])
                            <form method="POST" action="{{ route('admin.eleves.anterieurs.destroy', [$eleve, $e['id']]) }}" onsubmit="return confirm('Retirer cette année du parcours ?')">
                                @csrf @method('DELETE')
                                <button class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-red-200 text-red-700 hover:bg-red-50">Retirer</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-gray-500">
                    Aucune année enregistrée pour le moment.
                    @if($admin)
                        <a href="{{ route('admin.inscriptions.create', ['eleve_id' => $eleve->id]) }}" class="block mt-3 font-semibold text-blue-900 hover:underline">Inscrire dans une classe</a>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Années faites ailleurs avant l'arrivée --}}
        @if($admin)
            <div class="bg-white rounded-2xl shadow p-5" x-data="{ ouvert: {{ $errors->hasAny(['annee', 'ecole', 'classe', 'moyenne']) ? 'true' : 'false' }} }">
                <button type="button" @click="ouvert = !ouvert" class="font-bold text-gray-800">
                    + Ajouter une année faite dans un autre établissement
                </button>
                <form x-show="ouvert" x-cloak method="POST" action="{{ route('admin.eleves.anterieurs.store', $eleve) }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @csrf
                    <label class="text-sm">Année scolaire *
                        <input name="annee" value="{{ old('annee') }}" placeholder="2022-2023" required maxlength="20" class="mt-1 w-full rounded-md border-gray-300">
                    </label>
                    <label class="text-sm">Établissement *
                        <input name="ecole" value="{{ old('ecole') }}" required maxlength="150" class="mt-1 w-full rounded-md border-gray-300">
                    </label>
                    <label class="text-sm">Ville
                        <input name="ville" value="{{ old('ville') }}" maxlength="100" class="mt-1 w-full rounded-md border-gray-300">
                    </label>
                    <label class="text-sm">Classe *
                        <input name="classe" value="{{ old('classe') }}" placeholder="CM2" required maxlength="50" class="mt-1 w-full rounded-md border-gray-300">
                    </label>
                    <label class="text-sm">Moyenne annuelle (sur {{ $ecole->note_max }})
                        <input name="moyenne" type="number" step="0.01" min="0" max="{{ $ecole->note_max }}" value="{{ old('moyenne') }}" class="mt-1 w-full rounded-md border-gray-300">
                    </label>
                    <label class="text-sm">Décision
                        <select name="decision" class="mt-1 w-full rounded-md border-gray-300">
                            <option value="">Non renseignée</option>
                            @foreach(\App\Models\Inscription::DECISIONS as $code => $libelle)
                                <option value="{{ $code }}" @selected(old('decision') === $code)>{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm sm:col-span-2">Observation
                        <input name="observation" value="{{ old('observation') }}" maxlength="255" class="mt-1 w-full rounded-md border-gray-300">
                    </label>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Enregistrer</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>

@if($chrono->whereNotNull('moyenne')->count() > 1)
    @push('scripts')
    <script src="{{ asset('vendor/chartjs-4.4.0/chart.umd.js') }}"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const zone = document.getElementById('graphiqueParcours');
        if (!zone || !window.Chart) return;
        const max = {{ (int) $ecole->note_max }};
        const seuil = {{ round($seuil * $ecole->note_max / 20, 2) }};
        const donnees = {{ Js::from($chrono->map(fn ($e) => [
            'annee' => $e['annee'] . ($e['interne'] ? '' : ' *'),
            'classe' => $e['classe'],
            'moyenne' => $e['moyenne'] !== null ? round($e['moyenne'] * $ecole->note_max / 20, 2) : null,
        ])) }};
        new Chart(zone, {
            type: 'line',
            data: {
                labels: donnees.map(d => [d.annee, d.classe]),
                datasets: [
                    { label: 'Moyenne annuelle', data: donnees.map(d => d.moyenne), borderColor: '#1e3a8a', backgroundColor: '#1e3a8a', tension: 0.3, spanGaps: true, pointRadius: 5 },
                    { label: 'Moyenne de passage', data: donnees.map(() => seuil), borderColor: '#d97706', borderDash: [6, 4], pointRadius: 0, borderWidth: 1.5 },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { min: 0, max: max } },
            },
        });
    });
    </script>
    @endpush
@endif
@endsection
