@extends('layouts.app')
@section('title', 'Retards de paiement')
@php $ecole = \App\Models\Etablissement::courant(); @endphp
@section('content')
<div class="space-y-6">
    @include('finances._onglets')
    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
        <p class="text-sm text-gray-700 dark:text-gray-300">{{ $eleves->total() }} élève(s) en retard. Total de l'école : <strong>{{ $ecole->montant($total) }}</strong></p>
        <form method="GET" class="sm:ml-auto flex gap-2">
            <input type="hidden" name="annee" value="{{ $annee->id }}">
            <select name="classe" aria-label="Classe" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white"><option value="">Toutes les classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request()->integer('classe') === $c->id)>{{ $c->nom }}</option>@endforeach</select>
        </form>
        <a href="{{ route('finances.retards.exporter', request()->only('annee', 'classe')) }}" class="px-4 py-2 text-center text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Exporter en Excel</a>
    </div>
    <form method="POST" action="{{ route('finances.retards.relancer', ['annee' => $annee->id]) }}" x-data="{ tout: true }">
        @csrf
        @error('eleves')<p class="mb-3 text-sm text-red-600">{{ $message }}</p>@enderror
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-800">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase"><tr>
                    <th class="px-4 py-3"><input type="checkbox" checked aria-label="Tout cocher" @change="$root.querySelectorAll('input[name=\'eleves[]\']').forEach(c => c.checked = $event.target.checked)" class="rounded"></th>
                    <th class="px-4 py-3">Élève</th><th class="px-4 py-3">Classe</th><th class="px-4 py-3 text-right">En retard</th><th class="px-4 py-3 text-right">Jours</th><th class="px-4 py-3">Parents</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($eleves as $e)
                        <tr>
                            <td class="px-4 py-3"><input type="checkbox" name="eleves[]" value="{{ $e->id }}" checked aria-label="Relancer {{ $e->nom_complet }}" class="rounded border-gray-300"></td>
                            <td class="px-4 py-3"><a href="{{ route('finances.eleves.show', ['eleve' => $e, 'annee' => $annee->id]) }}" class="font-semibold text-blue-900 hover:underline">{{ $e->nom_complet }}</a><p class="text-xs text-gray-600">{{ $e->matricule }}</p></td>
                            <td class="px-4 py-3">{{ $e->inscriptions->first(fn ($i) => $i->estActive())?->classe?->nom ?? 'Parti' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap font-semibold text-red-700">{{ $ecole->montant($e->retard) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ (int) \Illuminate\Support\Carbon::parse($e->retard_depuis)->diffInDays(today()) }}</td>
                            <td class="px-4 py-3 text-xs">@forelse($e->parents as $p)<div>{{ $p->prenom }} {{ $p->nom }}{{ $p->telephone ? ", $p->telephone" : '' }}</div>@empty Aucun parent lié @endforelse</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-600">Aucun retard.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($eleves->isNotEmpty())<button onclick="return confirm('Envoyer une relance aux parents des élèves cochés ?')" class="mt-4 inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Relancer les parents cochés</button>@endif
    </form>
    {{ $eleves->links() }}
</div>
@endsection
