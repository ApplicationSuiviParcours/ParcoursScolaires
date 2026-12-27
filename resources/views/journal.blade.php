@extends('layouts.app')
@section('title', 'Journal des actions')
@php $champ = 'px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white'; @endphp
@section('content')
<div class="space-y-6">
    <p class="text-sm text-gray-700 dark:text-gray-300">Suppressions, paiements, annulations, réductions, notes corrigées, comptes et rôles. Personne ne peut modifier ce journal depuis l'application.</p>
    <form method="GET" class="flex flex-wrap items-end gap-3 text-sm text-gray-700 dark:text-gray-300">
        @if($plateforme)
            <label>École<br><select name="ecole" class="{{ $champ }}"><option value="">Toutes</option>@foreach($ecoles as $id => $nom)<option value="{{ $id }}" @selected((int) $filtres['ecole'] === $id)>{{ $nom }}</option>@endforeach</select></label>
        @endif
        <label>Action<br><select name="action" class="{{ $champ }}"><option value="">Toutes</option>@foreach(\App\Models\JournalAction::ACTIONS as $v => $l)<option value="{{ $v }}" @selected($filtres['action'] === $v)>{{ $l }}</option>@endforeach</select></label>
        <label>Sur<br><select name="objet" class="{{ $champ }}"><option value="">Tout</option>@foreach($objets as $o)<option @selected($filtres['objet'] === $o)>{{ $o }}</option>@endforeach</select></label>
        <label>Du<br><input type="date" name="du" value="{{ $filtres['du'] }}" class="{{ $champ }}"></label>
        <label>Au<br><input type="date" name="au" value="{{ $filtres['au'] }}" class="{{ $champ }}"></label>
        <label>Recherche<br><input name="q" value="{{ $filtres['q'] }}" placeholder="Élève, reçu, auteur" class="{{ $champ }}"></label>
        <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Afficher</button>
    </form>
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left text-gray-800">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Auteur</th>@if($plateforme)<th class="px-4 py-3">École</th>@endif<th class="px-4 py-3">Action</th><th class="px-4 py-3">Sur</th><th class="px-4 py-3">Détail</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($lignes as $l)
                    <tr class="align-top">
                        <td class="px-4 py-3 whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $l->auteur }}@if($l->ip)<p class="text-xs text-gray-600">{{ $l->ip }}</p>@endif</td>
                        @if($plateforme)<td class="px-4 py-3">{{ $l->etablissement?->nom ?? '—' }}</td>@endif
                        <td class="px-4 py-3 whitespace-nowrap font-semibold {{ in_array($l->action, ['suppression', 'annulation'], true) ? 'text-red-700' : '' }}">{{ $l->action_libelle }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $l->objet }}</td>
                        <td class="px-4 py-3 break-words">{{ $l->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-600">Aucune action ne correspond.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $lignes->links() }}
</div>
@endsection
