@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
    $max = $ecole->note_max ?: 20;
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $echelle = fn ($sur20) => $nombre($sur20 * $max / 20);
    $classe = $classes->firstWhere('id', $classeId);
    $pret = $classeId && $anneeScolaireId;
@endphp

@section('title', 'Notes par classe')
@section('sous-titre', 'Toutes les notes d\'une classe pour une période, avec la moyenne de chaque élève.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.notes.index')">Toutes les notes</x-ui.bouton>
    @if($pret && count($evaluations))
        <x-ui.bouton genre="secondaire" :href="route('admin.notes.export', ['classe_id' => $classeId, 'annee_scolaire_id' => $anneeScolaireId, 'periode' => $periode])">Exporter</x-ui.bouton>
    @endif
    <x-ui.bouton :href="route('admin.notes.import')">Importer</x-ui.bouton>
@endsection

@section('content')
<form method="GET" class="{{ Ui::CARTE }} mb-6 grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <x-ui.champ label="Classe" nom="classe_id">
        <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Choisir…</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" @selected($classeId == $c->id)>{{ $c->nom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Période" nom="periode">
        <select id="periode" name="periode" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            @foreach($periodes as $p)<option @selected($periode === $p)>{{ $p }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Type d'évaluation" nom="type_evaluation">
        <select id="type_evaluation" name="type_evaluation" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Tous</option>
            @foreach($typesEvaluation as $code => $libelle)<option value="{{ $code }}" @selected($typeEvaluation === $code)>{{ $libelle }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
        <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected($anneeScolaireId == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
        </select>
    </x-ui.champ>
    <noscript><x-ui.bouton type="submit">Afficher</x-ui.bouton></noscript>
</form>

@if(! $pret)
    <x-ui.carte><x-ui.vide titre="Choisissez une classe" texte="Le tableau affiche alors les notes de chaque élève, évaluation par évaluation." /></x-ui.carte>
@elseif($eleves->isEmpty())
    <x-ui.carte><x-ui.vide titre="Aucun élève inscrit" texte="Cette classe n'a pas d'élève inscrit pour cette année." /></x-ui.carte>
@else
    @if(count($stats))
        <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
            @foreach($stats as $stat)
                <div class="{{ Ui::CARTE }} p-4">
                    <p class="truncate text-sm text-gray-500 dark:text-gray-400" title="{{ $stat['matiere']?->nom }}">{{ $stat['matiere']?->nom }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums text-gray-900 dark:text-white">{{ $echelle($stat['moyenne']) }} <span class="text-sm font-normal text-gray-400">/ {{ $max }}</span></p>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10"><div class="h-full rounded-full bg-primary-500" style="width: {{ $stat['count'] ? round($stat['reussites'] * 100 / $stat['count']) : 0 }}%"></div></div>
                    <p class="mt-1 text-xs text-gray-500">{{ $stat['count'] ? round($stat['reussites'] * 100 / $stat['count']) : 0 }} % de réussite · {{ $echelle($stat['min']) }} à {{ $echelle($stat['max']) }}</p>
                </div>
            @endforeach
        </div>
    @endif

    <div class="{{ Ui::CARTE }} overflow-hidden">
        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-white/10">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $classe?->nom }} · {{ $periode }}</h2>
            <span class="text-sm text-gray-500">{{ $eleves->count() }} élèves · {{ count($evaluations) }} évaluations</span>
        </div>
        @if(count($evaluations) === 0)
            <x-ui.vide titre="Aucune évaluation sur cette période" />
        @else
            <div class="overflow-x-auto">
                <table class="{{ Ui::TABLEAU }}">
                    <thead class="{{ Ui::TETE }}">
                        <tr>
                            <th class="{{ Ui::TH }} sticky left-0 z-10 bg-gray-50 dark:bg-gray-900">Élève</th>
                            @foreach($evaluations as $ev)
                                <th class="{{ Ui::TH }} text-center normal-case" title="{{ $ev->nom }} ({{ $ev->matiere?->nom }})">
                                    <a href="{{ route('admin.evaluations.show', $ev) }}" class="hover:text-primary-700 dark:hover:text-primary-300">
                                        <span class="block font-semibold uppercase">{{ $ev->matiere?->code ?? mb_substr($ev->matiere?->nom ?? '?', 0, 4) }}</span>
                                        <span class="block font-normal">{{ $ev->date_evaluation?->format('d/m') }}</span>
                                    </a>
                                </th>
                            @endforeach
                            <th class="{{ Ui::TH }} text-right">Moyenne</th>
                        </tr>
                    </thead>
                    <tbody class="{{ Ui::LIGNES }}">
                        @foreach($eleves as $eleve)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                                <td class="{{ Ui::TD }} sticky left-0 z-10 whitespace-nowrap bg-white dark:bg-gray-900">
                                    <a href="{{ route('admin.notes.by-eleve', $eleve) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $eleve->nom }} {{ $eleve->prenom }}</a>
                                </td>
                                @foreach($evaluations as $ev)
                                    @php $n = $notesMatrice[$eleve->id][$ev->id] ?? null; @endphp
                                    <td class="{{ Ui::TD }} text-center tabular-nums">
                                        @if($n)
                                            <a href="{{ route('admin.notes.edit', $n) }}" class="{{ $n->est_reussite ? 'text-gray-900 dark:text-white' : 'text-red-600 dark:text-red-400' }} hover:underline" title="{{ $nombre($n->note) }} / {{ $nombre($ev->bareme ?: 20) }}">{{ $nombre($n->note) }}</a>
                                        @else
                                            <a href="{{ route('admin.notes.create', ['evaluation_id' => $ev->id, 'eleve_id' => $eleve->id]) }}" class="text-gray-300 hover:text-primary-600 dark:text-gray-600" title="Saisir la note">—</a>
                                        @endif
                                    </td>
                                @endforeach
                                @php $moy = $moyennes[$eleve->id] ?? null; @endphp
                                <td class="{{ Ui::TD }} whitespace-nowrap text-right font-semibold tabular-nums {{ $moy !== null && $moy < $ecole->seuil_sur20 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">
                                    {{ $moy !== null ? $echelle($moy) : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="border-t border-gray-100 px-4 py-3 text-xs text-gray-500 dark:border-white/10">Notes sur le barème de chaque évaluation ; moyennes sur {{ $max }}, pondérées par les coefficients. Cliquez sur une note pour la corriger, sur un tiret pour la saisir.</p>
        @endif
    </div>
@endif
@endsection
