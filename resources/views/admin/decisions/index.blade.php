@extends('layouts.app')

@section('title', "Décisions de fin d'année")

@section('header')
    <h2 class="text-lg sm:text-xl font-semibold leading-tight text-gray-800">Décisions de fin d'année</h2>
@endsection

@section('content')
<div class="">
    <div class="space-y-5">


        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-gray-600 mb-4">
                Choisissez une classe. Le système propose « Admis » si la moyenne annuelle atteint
                {{ $ecole->noteAvecMax($ecole->seuil_sur20) }}, sinon « Redouble ». Vous validez ou corrigez
                (orienté, transféré, exclu, abandon). La décision paraît dans le parcours, décide du certificat de réussite
                et guide la réinscription.
            </p>
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <label class="text-sm">Année scolaire
                    <select name="annee_scolaire_id" onchange="this.form.classe_id.value=''; this.form.submit()" class="mt-1 w-full rounded-md border-gray-300">
                        @foreach($annees as $a)
                            <option value="{{ $a->id }}" @selected($annee?->id === $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm">Classe
                    <select name="classe_id" onchange="this.form.submit()" class="mt-1 w-full rounded-md border-gray-300">
                        <option value="">Choisir…</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" @selected($classe?->id === $c->id)>{{ $c->nom }}</option>
                        @endforeach
                    </select>
                </label>
                <noscript><button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Afficher</button></noscript>
            </form>
        </div>

        @if($classe)
            <form method="POST" action="{{ route('admin.decisions.store') }}" class="bg-white rounded-xl shadow" x-data>
                @csrf
                <input type="hidden" name="classe_id" value="{{ $classe->id }}">
                <input type="hidden" name="annee_scolaire_id" value="{{ $annee->id }}">

                <div class="p-4 border-b flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <h3 class="font-bold text-gray-800">{{ $classe->nom }} · {{ $annee->nom }} · {{ $lignes->count() }} élève(s)</h3>
                    @if($lignes->isNotEmpty())
                        <button type="button" class="text-sm font-semibold text-blue-900 hover:underline"
                                @click="$root.querySelectorAll('select[data-proposition]').forEach(s => { if (!s.value && s.dataset.proposition) s.value = s.dataset.proposition })">
                            Remplir les cases vides avec les propositions
                        </button>
                    @endif
                </div>

                @if($lignes->isEmpty())
                    <p class="p-8 text-center text-gray-500">Aucun élève inscrit dans cette classe pour cette année.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="px-4 py-3">Élève</th>
                                    <th class="px-4 py-3">Moyenne annuelle</th>
                                    <th class="px-4 py-3">Proposition</th>
                                    <th class="px-4 py-3">Décision</th>
                                    <th class="px-4 py-3">Motif (facultatif)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($lignes as $l)
                                    @php $i = $l['inscription']; @endphp
                                    <tr>
                                        <td class="px-4 py-3">
                                            <a href="{{ route('admin.eleves.parcours', $l['eleve']) }}" class="font-semibold text-gray-900 hover:underline">{{ $l['eleve']->nom }} {{ $l['eleve']->prenom }}</a>
                                            <span class="block text-xs text-gray-500">{{ $l['eleve']->matricule }}</span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @if($l['moyenne'] !== null)
                                                <span class="font-bold {{ $l['moyenne'] >= $ecole->seuil_sur20 ? 'text-green-700' : 'text-amber-700' }}">{{ $ecole->noteAvecMax($l['moyenne']) }}</span>
                                                <span class="block text-xs text-gray-500">{{ $l['bulletins'] }} bulletin(s)</span>
                                            @else
                                                <span class="text-gray-400">Pas de bulletin</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-gray-600">{{ \App\Models\Inscription::DECISIONS[$l['proposition']] ?? '--' }}</td>
                                        <td class="px-4 py-3">
                                            <select name="decisions[{{ $i->id }}][decision]" data-proposition="{{ $l['proposition'] }}" class="w-full min-w-[11rem] rounded-md border-gray-300 text-sm">
                                                <option value="">À décider</option>
                                                @foreach(\App\Models\Inscription::DECISIONS as $code => $libelle)
                                                    <option value="{{ $code }}" @selected(old("decisions.$i->id.decision", $i->decision) === $code)>{{ $libelle }}</option>
                                                @endforeach
                                            </select>
                                            @if($i->decision_le)
                                                <span class="block text-xs text-gray-500 mt-1">Validée le {{ $i->decision_le->format('d/m/Y') }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <input name="decisions[{{ $i->id }}][motif]" value="{{ old("decisions.$i->id.motif", $i->decision_motif) }}" maxlength="255" class="w-full min-w-[10rem] rounded-md border-gray-300 text-sm">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t">
                        <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Enregistrer les décisions</button>
                    </div>
                @endif
            </form>
        @endif
    </div>
</div>
@endsection
