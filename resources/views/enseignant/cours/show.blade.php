@extends('layouts.app')
@section('title', $cours->titre)
@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
    <a href="{{ route('enseignant.cours.index', $cours->estModifiable() ? [] : ['annee' => $cours->annee_scolaire_id]) }}" class="text-sm font-medium text-blue-900 hover:underline">Retour à mes cours</a>
    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-3 text-sm text-gray-800">
        <div class="flex flex-wrap items-center gap-3"><p class="font-semibold">{{ $cours->matiere->nom }}, {{ $cours->classes->pluck('nom')->implode(', ') }}, {{ $cours->anneeScolaire->nom }}</p>@include('enseignant.cours._etat', ['c' => $cours])</div>
        @if($cours->masque_le)<p class="p-3 text-red-900 bg-red-50 border border-red-200 rounded-lg">Masqué par {{ $cours->masque_par }} : {{ $cours->masque_motif }}</p>@endif
        @if($cours->chapitre || $cours->periode)<p>{{ collect([$cours->chapitre ? "Chapitre : {$cours->chapitre->titre}" : null, $cours->periode])->filter()->implode(', ') }}</p>@endif
        @if($cours->description)<p class="whitespace-pre-line">{{ $cours->description }}</p>@endif
        <p class="text-gray-600">{{ $cours->fichier_nom }} ({{ $cours->taille_lisible }})</p>
        <div class="flex flex-wrap gap-2 pt-1">
            <a href="{{ route('cours.fichier', $cours->id) }}" target="_blank" class="px-4 py-2.5 font-semibold bg-blue-900 text-white rounded-lg hover:bg-blue-800">Ouvrir le PDF</a>
            @if($cours->estModifiable())
                <a href="{{ route('enseignant.cours.edit', $cours) }}" class="px-4 py-2.5 font-semibold border border-blue-900 text-blue-900 rounded-lg hover:bg-blue-50">Modifier</a>
                <form method="POST" action="{{ route('enseignant.cours.destroy', $cours) }}" onsubmit="return confirm('Supprimer définitivement ce cours et son fichier ?')">@csrf @method('DELETE')<button class="px-4 py-2.5 font-semibold border border-red-700 text-red-700 rounded-lg hover:bg-red-50">Supprimer</button></form>
            @endif
        </div>
    </section>

    @if($copiePour->isNotEmpty())
        <form method="POST" action="{{ route('enseignant.cours.dupliquer', $cours) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-3 text-sm text-gray-800">
            @csrf
            <h2 class="text-base font-bold text-gray-900">Réutiliser ce cours</h2>
            <p>Une copie en brouillon est créée pour les classes choisies, année {{ $copiePour[$copiePour->keys()->first()]->anneeScolaire->nom }}.</p>
            <div class="flex flex-wrap gap-x-4 gap-y-2">@foreach($copiePour as $a)<label class="flex items-center gap-2"><input type="checkbox" name="classes[]" value="{{ $a->classe_id }}" class="rounded border-gray-300"> {{ $a->classe->nom }}</label>@endforeach</div>
            @error('classes')<p class="text-red-600">{{ $message }}</p>@enderror
            <button class="px-4 py-2.5 font-semibold border border-blue-900 text-blue-900 rounded-lg hover:bg-blue-50">Dupliquer</button>
        </form>
    @endif

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-200"><h2 class="text-base font-bold text-gray-900">Qui a ouvert le cours</h2>
            <p class="mt-1 text-sm text-gray-700">{{ $eleves->reject(fn ($l) => $l['consultations']->isEmpty())->count() }} élève(s) sur {{ $eleves->count() }}. En tout, {{ $vues }} lecture(s) et {{ $telechargements }} téléchargement(s), parents compris.</p></div>
        <div class="overflow-x-auto"><table class="w-full text-sm text-left text-gray-800">
            <thead class="bg-gray-50 text-xs uppercase text-gray-700"><tr><th class="px-4 py-3">Élève</th><th class="px-4 py-3">Classe</th><th class="px-4 py-3">Première ouverture</th><th class="px-4 py-3 text-right">Ouvertures</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($eleves as $l)
                    <tr><td class="px-4 py-3 font-medium">{{ $l['eleve']->nom_complet }}</td><td class="px-4 py-3">{{ $l['classe'] }}</td><td class="px-4 py-3">{{ $l['consultations']->min('created_at')?->format('d/m/Y à H:i') ?? 'Pas encore ouvert' }}</td><td class="px-4 py-3 text-right tabular-nums">{{ $l['consultations']->count() }}</td></tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-700">Aucun élève inscrit dans ces classes.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
</div>
@endsection
