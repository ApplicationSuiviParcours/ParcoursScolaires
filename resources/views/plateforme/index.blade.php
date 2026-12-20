@extends('layouts.app')

@section('title', 'Établissements')

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $total }} établissement(s), dont {{ $actifs }} actif(s)</p>
        <a href="{{ route('plateforme.etablissements.create') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-900 text-white text-sm font-semibold rounded-lg hover:bg-blue-800">
            + Nouvel établissement
        </a>
    </div>

    <dl class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            'Élèves inscrits' => $totaux['inscrits'],
            'Enseignants' => $totaux['enseignants'],
            'Classes' => $totaux['classes'],
            'Taux de réussite' => $totaux['reussite'] === null ? '—' : $totaux['reussite'] . ' %',
        ] as $libelle => $valeur)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
                <dt class="text-sm text-gray-600">{{ $libelle }}</dt>
                <dd class="mt-1 text-2xl font-bold text-gray-900 tabular-nums">{{ $valeur }}</dd>
            </div>
        @endforeach
    </dl>
    <p class="text-xs text-gray-600 dark:text-gray-300">Année scolaire active de chaque école. Taux de réussite : part des élèves dont la moyenne des bulletins atteint la moyenne de passage de leur école.</p>

    <p role="status" class="px-4 py-3 text-sm rounded-lg border {{ $sauvegarde['a_jour'] ? 'bg-green-50 border-green-200 text-green-900' : 'bg-red-50 border-red-200 text-red-900' }}">
        @if($sauvegarde['a_jour'])
            Dernière sauvegarde automatique : {{ $sauvegarde['date']->format('d/m/Y à H:i') }}.
        @else
            <strong>{{ $sauvegarde['date'] ? 'Dernière sauvegarde réussie : ' . $sauvegarde['date']->format('d/m/Y à H:i') . '.' : 'Aucune sauvegarde automatique pour le moment.' }}</strong>
            {{ $sauvegarde['erreur'] ?: 'Vérifiez que la tâche planifiée est installée sur le serveur.' }}
        @endif
    </p>

    <form method="GET" class="flex gap-2 max-w-xl">
        <label for="q" class="sr-only">Rechercher</label>
        <input id="q" name="q" value="{{ $recherche }}" placeholder="Nom, sigle, ville ou préfixe" class="flex-1 min-w-0 px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white">
        <button class="px-4 py-2.5 bg-blue-900 text-white text-sm font-semibold rounded-lg hover:bg-blue-800">Rechercher</button>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left text-gray-800">
            <thead class="bg-blue-900 text-white text-xs uppercase">
                <tr>
                    <th class="px-4 py-3">Établissement</th>
                    <th class="px-4 py-3">Préfixe</th>
                    <th class="px-4 py-3">Année active</th>
                    <th class="px-4 py-3 text-right">Inscrits</th>
                    <th class="px-4 py-3 text-right">Enseignants</th>
                    <th class="px-4 py-3 text-right">Classes</th>
                    <th class="px-4 py-3 text-right">Réussite</th>
                    <th class="px-4 py-3">Abonnement</th>
                    <th class="px-4 py-3">État</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($etablissements as $etablissement)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('plateforme.etablissements.show', $etablissement) }}" class="font-semibold text-blue-900 hover:underline">{{ $etablissement->nom }}</a>
                            <p class="text-xs text-gray-600">{{ collect([$etablissement->sigle, $etablissement->type_libelle, $etablissement->ville])->filter()->implode(' · ') }}</p>
                        </td>
                        <td class="px-4 py-3 font-mono">{{ $etablissement->prefixe_matricule }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $bilan[$etablissement->id]['annee'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $bilan[$etablissement->id]['inscrits'] }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $etablissement->enseignants_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $etablissement->classes_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $bilan[$etablissement->id]['reussite'] === null ? '—' : $bilan[$etablissement->id]['reussite'] . ' %' }}</td>
                        <td class="px-4 py-3">@include('plateforme._abonnement-etat', ['s' => $abonnements[$etablissement->id]])</td>
                        <td class="px-4 py-3">@include('plateforme.etat', ['actif' => $etablissement->actif])</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('plateforme.etablissements.edit', $etablissement) }}" class="text-blue-900 font-medium hover:underline">Modifier</a></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-10 text-center text-gray-600">Aucun établissement ne correspond à cette recherche.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $etablissements->links() }}
</div>
@endsection
