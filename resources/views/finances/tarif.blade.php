@extends('layouts.app')
@section('title', $grille->exists ? 'Modifier le tarif' : 'Nouveau tarif')
@php
    $ecole = \App\Models\Etablissement::courant();
    $champ = 'w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white';
    $portee = old('portee', $grille->classe_id ? 'classe' : ($grille->niveau ? 'niveau' : 'ecole'));
    $tranches = array_values(old('echeances', $grille->exists
        ? $grille->echeances->map(fn ($e) => ['libelle' => $e->libelle, 'montant' => $e->montant, 'date_limite' => $e->date_limite->toDateString()])->all()
        : [['libelle' => 'Tranche 1', 'montant' => '', 'date_limite' => '']]));
@endphp
@section('content')
<div class="max-w-4xl mx-auto">
    <form method="POST" action="{{ $grille->exists ? route('finances.tarifs.update', $grille) : route('finances.tarifs.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm"
          x-data="{ portee: @js($portee), tranches: @js($tranches), total() { return this.tranches.reduce((s, t) => s + (parseInt(t.montant) || 0), 0).toLocaleString('fr-FR') } }">
        @csrf @if($grille->exists) @method('PUT') @endif
        <input type="hidden" name="annee_scolaire_id" value="{{ $annee->id }}">
        <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            <p class="sm:col-span-2 text-sm text-gray-700">Année scolaire <strong>{{ $annee->nom }}</strong></p>
            <div class="sm:col-span-2">
                <label for="type_frais_id" class="block mb-1 text-sm font-semibold text-gray-700">Frais</label>
                <select id="type_frais_id" name="type_frais_id" required class="{{ $champ }}">@foreach($types as $t)<option value="{{ $t->id }}" @selected((int) old('type_frais_id', $grille->type_frais_id) === $t->id)>{{ $t->nom }}</option>@endforeach</select>
                @error('type_frais_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="portee" class="block mb-1 text-sm font-semibold text-gray-700">Pour</label>
                <select id="portee" name="portee" x-model="portee" class="{{ $champ }}"><option value="ecole">Toutes les classes</option><option value="niveau">Un niveau</option><option value="classe">Une classe</option></select>
                <p class="mt-1 text-xs text-gray-600">Le tarif d'une classe passe avant celui de son niveau, puis celui de l'école.</p>
                @error('portee')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <div x-show="portee === 'niveau'"><label for="niveau" class="block mb-1 text-sm font-semibold text-gray-700">Niveau</label>
                    <select id="niveau" name="niveau" class="{{ $champ }}"><option value="">Choisir</option>@foreach($niveaux as $n)<option @selected(old('niveau', $grille->niveau) === $n)>{{ $n }}</option>@endforeach</select></div>
                <div x-show="portee === 'classe'"><label for="classe_id" class="block mb-1 text-sm font-semibold text-gray-700">Classe</label>
                    <select id="classe_id" name="classe_id" class="{{ $champ }}"><option value="">Choisir</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected((int) old('classe_id', $grille->classe_id) === $c->id)>{{ $c->nom }}</option>@endforeach</select></div>
                @error('niveau')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                @error('classe_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="p-5 sm:p-6 border-t border-gray-200 space-y-3">
            <h2 class="text-base font-bold text-gray-900">Tranches</h2>
            <template x-for="(t, i) in tranches" :key="i">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <div class="sm:col-span-4"><label :for="'l' + i" class="block mb-1 text-xs font-semibold text-gray-700">Nom</label><input :id="'l' + i" :name="`echeances[${i}][libelle]`" x-model="t.libelle" required maxlength="100" class="{{ $champ }}"></div>
                    <div class="sm:col-span-3"><label :for="'m' + i" class="block mb-1 text-xs font-semibold text-gray-700">Montant ({{ $ecole->monnaie }})</label><input :id="'m' + i" :name="`echeances[${i}][montant]`" x-model="t.montant" type="number" min="1" step="1" required class="{{ $champ }}"></div>
                    <div class="sm:col-span-3"><label :for="'d' + i" class="block mb-1 text-xs font-semibold text-gray-700">Date limite</label><input :id="'d' + i" :name="`echeances[${i}][date_limite]`" x-model="t.date_limite" type="date" required class="{{ $champ }}"></div>
                    <div class="sm:col-span-2"><button type="button" x-show="tranches.length > 1" @click="tranches.splice(i, 1)" class="w-full px-3 py-2.5 text-sm font-medium text-red-700 border border-red-200 rounded-lg hover:bg-red-50">Retirer</button></div>
                </div>
            </template>
            <div class="flex items-center justify-between pt-2">
                <button type="button" x-show="tranches.length < 12" @click="tranches.push({ libelle: 'Tranche ' + (tranches.length + 1), montant: '', date_limite: '' })" class="px-4 py-2 text-sm font-semibold text-blue-900 border border-blue-900 rounded-lg hover:bg-blue-50">+ Ajouter une tranche</button>
                <p class="text-sm text-gray-900">Total : <strong x-text="total()"></strong> {{ $ecole->monnaie }}</p>
            </div>
            @foreach(collect($errors->getMessages())->filter(fn ($m, $c) => str_starts_with($c, 'echeances'))->flatten()->unique() as $m)<p class="text-sm text-red-600">{{ $m }}</p>@endforeach
        </div>
        <div class="px-5 sm:px-6 py-4 border-t border-gray-200 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
            @if($grille->exists)<p class="sm:mr-auto text-xs text-gray-600">Les sommes dues seront recalculées. Les versements déjà reçus sont conservés.</p>@endif
            <a href="{{ route('finances.tarifs', ['annee' => $annee->id]) }}" class="px-5 py-2.5 text-center text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">Annuler</a>
            <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Enregistrer et appliquer</button>
        </div>
    </form>
</div>
@endsection
