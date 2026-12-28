@extends('layouts.app')

@section('title', 'Mes classes')
@section('sous-titre', 'Les classes et matières qui vous sont confiées' . (($annee = \App\Models\AnneeScolaire::query()->where('active', true)->first()) ? ' en ' . $annee->nom : '') . '.')

@php use App\Support\Statistiques; @endphp

@section('content')
@if($classes->isEmpty())
    <x-ui.carte><x-ui.vide titre="Aucune classe pour le moment" texte="L'administration doit vous affecter à vos classes et matières. Elles apparaîtront ici." /></x-ui.carte>
@else
<div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
    @foreach($classes as $c)
        <x-ui.carte :titre="$c['classe']->nom" :sous-titre="$c['eleves'] . ' élève' . ($c['eleves'] > 1 ? 's' : '') . ' inscrit' . ($c['eleves'] > 1 ? 's' : '')" serre>
            <dl class="grid grid-cols-3 divide-x divide-gray-100 border-y border-gray-100 dark:divide-white/10 dark:border-white/10">
                <div class="px-5 py-3">
                    <dt class="text-xs text-gray-500">Évaluations</dt>
                    <dd class="text-lg font-semibold tabular-nums text-gray-900 dark:text-white">{{ $c['evaluations'] }}</dd>
                </div>
                <div class="px-5 py-3">
                    <dt class="text-xs text-gray-500">Moyenne</dt>
                    <dd class="text-lg font-semibold tabular-nums text-gray-900 dark:text-white">{{ $c['moyenne'] ? Statistiques::note($c['moyenne']) : '—' }}</dd>
                </div>
                <div class="px-5 py-3">
                    <dt class="text-xs text-gray-500">Absences non justifiées</dt>
                    <dd class="text-lg font-semibold tabular-nums {{ $c['non_justifiees'] ? 'text-amber-700 dark:text-amber-400' : 'text-gray-900 dark:text-white' }}">
                        @if($c['non_justifiees'])<a href="{{ route('enseignant.absences.index', ['classe_id' => $c['classe']->id, 'statut' => 'non_justifie']) }}" class="hover:underline">{{ $c['non_justifiees'] }}</a>@else 0 @endif
                    </dd>
                </div>
            </dl>
            <ul class="{{ \App\Support\Ui::LIGNES }}">
                @foreach($c['affectations'] as $affectation)
                    <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                        <p class="min-w-0 flex-1 font-medium text-gray-900 dark:text-white">{{ $affectation->matiere?->nom ?? 'Matière' }}</p>
                        <div class="flex flex-wrap gap-2">
                            <x-ui.bouton genre="secondaire" taille="petit" :href="route('enseignant.appel.create', ['affectation' => $affectation->id])">Faire l'appel</x-ui.bouton>
                            <x-ui.bouton genre="secondaire" taille="petit" :href="route('enseignant.notes.index', ['classe' => $c['classe']->id, 'matiere' => $affectation->matiere_id])">Notes</x-ui.bouton>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="flex flex-wrap gap-x-5 gap-y-2 border-t border-gray-100 px-5 py-3 text-sm dark:border-white/10">
                <a href="{{ route('enseignant.evaluations.create', ['classe_id' => $c['classe']->id]) }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">+ Nouvelle évaluation</a>
                <a href="{{ route('enseignant.evaluations.index', ['classe_id' => $c['classe']->id]) }}" class="text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">Évaluations</a>
                <a href="{{ route('enseignant.absences.index', ['classe_id' => $c['classe']->id]) }}" class="text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">Absences</a>
            </div>
        </x-ui.carte>
    @endforeach
</div>
@endif
@endsection
