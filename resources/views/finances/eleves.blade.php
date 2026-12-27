@extends('layouts.app')
@section('title', 'Situation des élèves')
@php $ecole = \App\Models\Etablissement::courant(); $champ = 'px-3 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white'; @endphp
@section('content')
<div class="space-y-6">
    @include('finances._onglets')
    <form method="GET" class="flex flex-col sm:flex-row gap-2">
        <input type="hidden" name="annee" value="{{ $annee->id }}">
        <input name="q" value="{{ request('q') }}" aria-label="Rechercher un élève" placeholder="Nom, prénom ou matricule" class="flex-1 min-w-0 {{ $champ }}">
        <select name="classe" aria-label="Classe" class="{{ $champ }}"><option value="">Toutes les classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request()->integer('classe') === $c->id)>{{ $c->nom }}</option>@endforeach</select>
        <select name="etat" aria-label="État" class="{{ $champ }}"><option value="">Tous</option><option value="retard" @selected(request('etat') === 'retard')>En retard</option><option value="solde" @selected(request('etat') === 'solde')>Tout réglé</option></select>
        <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Rechercher</button>
    </form>
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left text-gray-800">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase"><tr><th class="px-4 py-3">Élève</th><th class="px-4 py-3">Classe</th><th class="px-4 py-3 text-right">Dû</th><th class="px-4 py-3 text-right">Payé</th><th class="px-4 py-3 text-right">Reste</th><th class="px-4 py-3 text-right">En retard</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($eleves as $e)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3"><a href="{{ route('finances.eleves.show', ['eleve' => $e, 'annee' => $annee->id]) }}" class="font-semibold text-blue-900 hover:underline">{{ $e->nom_complet }}</a><p class="text-xs text-gray-600">{{ $e->matricule }}</p></td>
                        <td class="px-4 py-3">{{ $e->inscriptions->first(fn ($i) => $i->estActive())?->classe?->nom ?? 'Parti' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ $ecole->montant($e->du) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ $ecole->montant($e->paye) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap font-semibold">{{ $ecole->montant($e->du - $e->paye) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap {{ $e->retard > 0 ? 'text-red-700 font-semibold' : '' }}">{{ $e->retard > 0 ? $ecole->montant($e->retard) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-600">Aucun élève ne correspond.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $eleves->links() }}
</div>
@endsection
