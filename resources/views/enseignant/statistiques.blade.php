@extends('layouts.app')

@section('title', 'Mes statistiques')
@section('header')
        <div class="rounded-3xl p-8 mb-8 border-b border-gray-100 bg-white">
            <h1 class="text-2xl font-bold text-gray-900">Mes statistiques</h1>
            <p class="text-gray-500 mt-1">Vue d'ensemble de vos activités d'enseignement</p>
        </div>
@endsection

@section('content')
<div class="">
    <div class="">

        <form method="GET" class="mb-6 flex flex-wrap items-center gap-3">
            <label for="periode" class="text-sm font-medium text-gray-700 dark:text-gray-200">Période</label>
            <select id="periode" name="periode" onchange="this.form.submit()" class="rounded-xl border-gray-300 text-sm">
                <option value="">Toute l'année</option>
                @foreach($periodes as $p)
                    <option value="{{ $p }}" @selected($periode === $p)>{{ $p }}</option>
                @endforeach
            </select>
            <noscript><button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Afficher</button></noscript>
        </form>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            @foreach([
                'Évaluations' => $total['evaluations'],
                'Notes saisies' => $total['notes'],
                'Moyenne générale' => $total['moyenne'] === null ? '—' : number_format($total['moyenne'], 2, ',', ' ') . ' / 20',
                'Notes ≥ 10' => $total['reussite'] === null ? '—' : $total['reussite'] . ' %',
            ] as $titre => $valeur)
                <div class="bg-white shadow-lg rounded-2xl p-5">
                    <p class="text-sm text-gray-500">{{ $titre }}</p>
                    <p class="text-2xl font-bold text-blue-900 mt-1">{{ $valeur }}</p>
                </div>
            @endforeach
        </div>

        <div class="bg-white shadow-lg rounded-2xl overflow-x-auto">
            @if($lignes->isEmpty())
                <p class="p-12 text-center text-gray-500">Aucune évaluation pour cette période.</p>
            @else
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            @foreach(['Classe', 'Matière', 'Évaluations', 'Notes', 'Moyenne / 20', 'Min', 'Max', 'Notes ≥ 10'] as $titre)
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">{{ $titre }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($lignes as $ligne)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $ligne['classe'] }}</td>
                                <td class="px-4 py-3">{{ $ligne['matiere'] }}</td>
                                <td class="px-4 py-3">{{ $ligne['evaluations'] }}</td>
                                <td class="px-4 py-3">{{ $ligne['notes'] }}</td>
                                @foreach(['moyenne', 'min', 'max'] as $cle)
                                    <td class="px-4 py-3">{{ $ligne[$cle] === null ? '—' : number_format($ligne[$cle], 2, ',', ' ') }}</td>
                                @endforeach
                                <td class="px-4 py-3">{{ $ligne['reussite'] === null ? '—' : $ligne['reussite'] . ' %' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="mt-6 flex flex-wrap gap-4">
            <a href="{{ route('enseignant.evaluations.index') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Mes évaluations</a>
            <a href="{{ route('enseignant.notes.index') }}" class="px-4 py-2 bg-primary-600 text-white rounded-full hover:bg-primary-700">Mes notes</a>
            <a href="{{ route('enseignant.absences.statistiques') }}" class="px-4 py-2 bg-primary-600 text-white rounded-full hover:bg-primary-700">Absences</a>
        </div>
    </div>
</div>
@endsection
