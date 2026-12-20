@extends('layouts.app')
@section('title', 'Tarifs')
@php $ecole = \App\Models\Etablissement::courant(); $champ = 'w-full px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white'; @endphp
@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
    @include('finances._onglets')

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-200">
            <h2 class="text-base font-bold text-gray-900">Tarifs {{ $annee->nom }}</h2>
            @if($types->where('actif', true)->isNotEmpty())
                <a href="{{ route('finances.tarifs.create', ['annee' => $annee->id]) }}" class="px-4 py-2 text-center bg-blue-900 text-white text-sm font-semibold rounded-lg hover:bg-blue-800">+ Nouveau tarif</a>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-800">
                <thead class="bg-gray-50 text-xs uppercase text-gray-700"><tr><th class="px-4 py-3">Frais</th><th class="px-4 py-3">Pour</th><th class="px-4 py-3 text-right">Montant</th><th class="px-4 py-3">Tranches</th><th class="px-4 py-3"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($grilles as $g)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $g->typeFrais->nom }}</td>
                            <td class="px-4 py-3">{{ $g->portee }}</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap font-semibold">{{ $ecole->montant($g->montant) }}</td>
                            <td class="px-4 py-3 text-xs">@foreach($g->echeances as $e)<div class="whitespace-nowrap">{{ $e->libelle }} : {{ $ecole->montant($e->montant) }}, avant le {{ $e->date_limite->format('d/m/Y') }}</div>@endforeach</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('finances.tarifs.edit', $g) }}" class="text-blue-900 font-medium hover:underline">Modifier</a>
                                <form method="POST" action="{{ route('finances.tarifs.destroy', $g) }}" class="inline ml-3" onsubmit="return confirm('Supprimer ce tarif ? Les frais correspondants seront retirés aux élèves.')">@csrf @method('DELETE')<button class="text-red-700 font-medium hover:underline">Supprimer</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-gray-600">{{ $types->isEmpty() ? 'Commencez par créer un frais ci-dessous (inscription, scolarité…).' : 'Aucun tarif pour cette année.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <h2 class="px-5 py-4 text-base font-bold text-gray-900 border-b border-gray-200">Frais de l'école</h2>
        <div class="divide-y divide-gray-100">
            @foreach($types->concat([null]) as $t)
                <form method="POST" action="{{ $t ? route('finances.types.update', $t) : route('finances.types.store') }}" class="px-5 py-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    @csrf @if($t) @method('PUT') @endif
                    @php $i = $t?->id ?? 'nouveau'; @endphp
                    <div class="lg:col-span-2"><label for="nom-{{ $i }}" class="block mb-1 text-xs font-semibold text-gray-700">{{ $t ? 'Nom' : 'Nouveau frais' }}</label><input id="nom-{{ $i }}" name="nom" required maxlength="100" value="{{ $t?->nom }}" placeholder="Exemple : Scolarité" class="{{ $champ }}"></div>
                    <div><label for="cat-{{ $i }}" class="block mb-1 text-xs font-semibold text-gray-700">Catégorie</label><select id="cat-{{ $i }}" name="categorie" class="{{ $champ }}">@foreach(\App\Models\TypeFrais::CATEGORIES as $v => $l)<option value="{{ $v }}" @selected($t?->categorie === $v)>{{ $l }}</option>@endforeach</select></div>
                    <div><label for="obl-{{ $i }}" class="block mb-1 text-xs font-semibold text-gray-700">Application</label><select id="obl-{{ $i }}" name="obligatoire" class="{{ $champ }}"><option value="1" @selected($t?->obligatoire ?? true)>Tous les élèves inscrits</option><option value="0" @selected($t && !$t->obligatoire)>Au choix, élève par élève</option></select></div>
                    <div class="flex gap-2 items-center">
                        @if($t)<input type="hidden" name="actif" value="0"><label class="flex items-center gap-1 text-sm text-gray-700"><input type="checkbox" name="actif" value="1" @checked($t->actif) class="rounded border-gray-300"> Actif</label>@endif
                        <button class="ml-auto px-4 py-2 text-sm font-semibold rounded-lg {{ $t ? 'border border-gray-300 text-gray-700 hover:bg-gray-50' : 'bg-blue-900 text-white hover:bg-blue-800' }}">{{ $t ? 'Enregistrer' : 'Ajouter' }}</button>
                    </div>
                </form>
            @endforeach
        </div>
        @error('nom', 'type')<p class="px-5 pb-4 text-sm text-red-600">{{ $message }}</p>@enderror
    </section>
</div>
@endsection
