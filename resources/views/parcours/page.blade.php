{{--
    Parcours scolaire, page de l'administration. Élèves et parents le voient dans l'application mobile.
    Reçoit : $eleve, $ecole, $seuil, $etapes, $stats.
--}}
@extends('layouts.app')

@section('title', 'Parcours scolaire')
@section('sous-titre', $eleve->nom_complet . ' · matricule ' . $eleve->matricule . ($stats['cycles'] ? ' · ' . implode(' → ', $stats['cycles']) : ''))

@php
    $admin = true;
    $lienLivret = route('admin.eleves.livret', $eleve);
    $couleurDecision = fn (array $e) => match (true) {
        $e['decision'] === 'admis' => 'vert',
        in_array($e['decision'], ['redouble', 'abandon'], true) => 'orange',
        in_array($e['decision'], ['exclu'], true) => 'rouge',
        in_array($e['decision'], ['oriente', 'transfere'], true) => 'primaire',
        $e['en_cours'] => 'primaire',
        default => 'gris',
    };
    $chrono = $etapes->reverse()->values();
    $Ui = \App\Support\Ui::class;
@endphp

@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.show', $eleve)">Fiche de l'élève</x-ui.bouton>
    <x-ui.bouton icone="export" :href="$lienLivret">Livret de parcours (PDF)</x-ui.bouton>
@endsection

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat accent libelle="Moyenne générale" :valeur="$stats['moyenne_globale'] !== null ? $ecole->noteAvecMax($stats['moyenne_globale']) : '—'" />
        <x-ui.stat libelle="Années" :valeur="$stats['nombre_annees']" :aide="$stats['annees_ailleurs'] ? 'dont ' . $stats['annees_ailleurs'] . ' ailleurs' : null" />
        <x-ui.stat libelle="Redoublements" :valeur="$stats['redoublements']" :ton="$stats['redoublements'] ? 'attention' : null" />
        <x-ui.stat libelle="Bulletins" :valeur="$stats['total_bulletins']" />
    </div>

    @if($chrono->whereNotNull('moyenne')->count() > 1)
        <x-ui.carte titre="Évolution de la moyenne annuelle" :sous-titre="'Ligne pointillée : moyenne de passage (' . $ecole->noteAvecMax($seuil) . ')'">
            <div style="position:relative; height:220px;"><canvas id="graphiqueParcours" role="img" aria-label="Moyenne annuelle année par année"></canvas></div>
        </x-ui.carte>
    @endif

    <x-ui.carte titre="Année par année" serre>
        <x-slot:action><a href="{{ route('admin.decisions.index') }}" class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">Décisions de fin d'année</a></x-slot:action>
        <div class="divide-y divide-gray-100 dark:divide-white/10">
            @forelse($etapes as $e)
                <div class="p-5 {{ $e['interne'] ? '' : 'bg-gray-50/70 dark:bg-white/[0.02]' }}">
                    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge couleur="primaire">{{ $e['annee'] }}</x-ui.badge>
                                <span class="text-base font-semibold text-gray-900 dark:text-white">{{ $e['classe'] }}</span>
                                @if($e['cycle'])<x-ui.badge>{{ $e['cycle'] }}</x-ui.badge>@endif
                                @if($e['redoublant'])<x-ui.badge couleur="orange">Redoublant</x-ui.badge>@endif
                            </div>
                            <p class="mt-1 text-sm text-gray-500">
                                @if($e['interne'])
                                    {{ $e['ecole'] }}@if($e['date_inscription']) · inscrit le {{ $e['date_inscription']->format('d/m/Y') }}@endif
                                @else
                                    <span class="font-medium text-gray-700 dark:text-gray-300">Autre établissement :</span> {{ $e['ecole'] }}@if($e['ville']), {{ $e['ville'] }}@endif
                                @endif
                            </p>
                        </div>
                        <div class="shrink-0 md:text-right">
                            <x-ui.badge :couleur="$couleurDecision($e)">{{ $e['decision_libelle'] }}</x-ui.badge>
                            @if($e['motif'])<p class="mt-1 text-xs text-gray-500">{{ $e['motif'] }}</p>@endif
                            @if($e['interne'] && ! $e['decision_validee'] && ! $e['en_cours'] && $admin)<p class="mt-1 text-xs text-amber-700 dark:text-amber-400">Décision à valider</p>@endif
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                        @foreach($e['periodes'] as $libelle => $p)
                            <div class="rounded-lg border border-gray-200 px-3 py-2 dark:border-white/10">
                                <dt class="text-xs text-gray-500">{{ $libelle }}</dt>
                                <dd>
                                    @if($p && $p['moyenne'] !== null)
                                        <span class="font-medium tabular-nums {{ $p['moyenne'] >= $seuil ? 'text-gray-900 dark:text-white' : 'text-red-600 dark:text-red-400' }}">{{ $ecole->note($p['moyenne']) }}</span>
                                        @if($p['rang'])<span class="text-xs text-gray-500"> · {{ $p['rang'] }}{{ $p['rang'] == 1 ? 'er' : 'e' }}@if($p['effectif'])/{{ $p['effectif'] }}@endif</span>@endif
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                        <div class="rounded-lg border px-3 py-2 {{ $e['moyenne'] === null ? 'border-gray-200 dark:border-white/10' : ($e['moyenne'] >= $seuil ? 'border-green-200 bg-green-50 dark:border-green-500/30 dark:bg-green-500/10' : 'border-amber-200 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10') }}">
                            <dt class="text-xs text-gray-500">Moyenne annuelle</dt>
                            <dd class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ $e['moyenne'] !== null ? $ecole->noteAvecMax($e['moyenne']) : '—' }}</dd>
                        </div>
                    </dl>

                    @if($e['observation'] && ! in_array($e['observation'], ['Réinscription'], true))
                        <p class="mt-3 text-sm italic text-gray-600 dark:text-gray-400">« {{ $e['observation'] }} »</p>
                    @endif

                    <div class="mt-3 flex flex-wrap gap-2">
                        @if($admin && $e['interne'])
                            <x-ui.bouton genre="secondaire" taille="petit" :href="route('admin.bulletins.index', ['eleve_id' => $eleve->id, 'annee_scolaire_id' => $e['annee_id']])">Bulletins</x-ui.bouton>
                            <x-ui.bouton genre="secondaire" taille="petit" :href="route('admin.decisions.index', ['classe_id' => $e['classe_id'], 'annee_scolaire_id' => $e['annee_id']])">Décision</x-ui.bouton>
                        @endif
                        @if($e['certificat'] && $admin)
                            <x-ui.bouton taille="petit" icone="imprimer" :href="route('admin.eleves.certificat', ['eleve' => $eleve->id, 'annee_scolaire_id' => $e['annee_id']])">Certificat de réussite</x-ui.bouton>
                        @endif
                        @if($admin && ! $e['interne'])
                            <form method="POST" action="{{ route('admin.eleves.anterieurs.destroy', [$eleve, $e['id']]) }}" onsubmit="return confirm('Retirer cette année du parcours ?')">
                                @csrf @method('DELETE') <x-ui.bouton genre="discret" taille="petit" type="submit" class="!text-red-600">Retirer</x-ui.bouton>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.vide titre="Aucune année enregistrée">
                    @if($admin)<x-ui.bouton taille="petit" :href="route('admin.inscriptions.create', ['eleve_id' => $eleve->id])">Inscrire dans une classe</x-ui.bouton>@endif
                </x-ui.vide>
            @endforelse
        </div>
    </x-ui.carte>

    @if($admin)
        <form method="POST" action="{{ route('admin.eleves.anterieurs.store', $eleve) }}" class="space-y-6" x-data="{ ouvert: @js($errors->hasAny(['annee', 'ecole', 'classe', 'moyenne'])) }">
            @csrf
            <x-ui.bouton genre="secondaire" icone="plus" @click="ouvert = ! ouvert" x-show="! ouvert">Ajouter une année faite dans un autre établissement</x-ui.bouton>
            <div x-show="ouvert" x-cloak class="space-y-6">
                <x-ui.section titre="Année dans un autre établissement" description="Pour garder la trace de la scolarité avant l'arrivée de l'élève. Elle figure dans le parcours et le livret.">
                    <x-ui.champ label="Année scolaire" nom="annee" requis><input id="annee" name="annee" value="{{ old('annee') }}" placeholder="2022-2023" required maxlength="20" class="{{ $Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Classe" nom="classe" requis><input id="classe" name="classe" value="{{ old('classe') }}" placeholder="CM2" required maxlength="50" class="{{ $Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Établissement" nom="ecole" requis><input id="ecole" name="ecole" value="{{ old('ecole') }}" required maxlength="150" class="{{ $Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Ville" nom="ville"><input id="ville" name="ville" value="{{ old('ville') }}" maxlength="100" class="{{ $Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ :label="'Moyenne annuelle (sur ' . $ecole->note_max . ')'" nom="moyenne"><input id="moyenne" name="moyenne" type="number" step="0.01" min="0" max="{{ $ecole->note_max }}" value="{{ old('moyenne') }}" class="{{ $Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Décision" nom="decision">
                        <select id="decision" name="decision" class="{{ $Ui::CHAMP }}"><option value="">Non renseignée</option>@foreach(\App\Models\Inscription::DECISIONS as $code => $libelle)<option value="{{ $code }}" @selected(old('decision') === $code)>{{ $libelle }}</option>@endforeach</select>
                    </x-ui.champ>
                    <x-ui.champ label="Observation" nom="observation" class="sm:col-span-full"><input id="observation" name="observation" value="{{ old('observation') }}" maxlength="255" class="{{ $Ui::CHAMP }}"></x-ui.champ>
                </x-ui.section>
                <div class="grid grid-cols-1 lg:grid-cols-3 lg:gap-x-8"><div class="flex justify-end gap-3 lg:col-span-2 lg:col-start-2">
                    <x-ui.bouton genre="secondaire" @click="ouvert = false">Annuler</x-ui.bouton>
                    <x-ui.bouton type="submit">Enregistrer</x-ui.bouton>
                </div></div>
            </div>
        </form>
    @endif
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
