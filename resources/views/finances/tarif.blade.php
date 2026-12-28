@extends('layouts.app')
@section('title', $grille->exists ? 'Modifier le tarif' : 'Nouveau tarif')
@section('sous-titre', 'Année scolaire ' . $annee->nom . '. Les sommes dues par les élèves sont calculées à partir de ce tarif.')
@php
    $ecole = \App\Models\Etablissement::courant();
    $champ = \App\Support\Ui::CHAMP;
    $portee = old('portee', $grille->classe_id ? 'classe' : ($grille->niveau ? 'niveau' : 'ecole'));
    $tranches = array_values(old('echeances', $grille->exists
        ? $grille->echeances->map(fn ($e) => ['libelle' => $e->libelle, 'montant' => $e->montant, 'date_limite' => $e->date_limite->toDateString()])->all()
        : [['libelle' => 'Tranche 1', 'montant' => '', 'date_limite' => '']]));
@endphp
@section('content')
<form method="POST" action="{{ $grille->exists ? route('finances.tarifs.update', $grille) : route('finances.tarifs.store') }}" class="space-y-8"
      x-data="{ portee: @js($portee), tranches: @js($tranches), total() { return this.tranches.reduce((s, t) => s + (parseInt(t.montant) || 0), 0).toLocaleString('fr-FR') } }">
    @csrf @if($grille->exists) @method('PUT') @endif
    <input type="hidden" name="annee_scolaire_id" value="{{ $annee->id }}">

    <x-ui.section titre="Frais et élèves concernés" description="Le tarif d'une classe passe avant celui de son niveau, puis celui de toute l'école.">
        <x-ui.champ label="Frais" nom="type_frais_id" requis class="sm:col-span-full">
            <select id="type_frais_id" name="type_frais_id" required class="{{ $champ }}">@foreach($types as $t)<option value="{{ $t->id }}" @selected((int) old('type_frais_id', $grille->type_frais_id) === $t->id)>{{ $t->nom }}</option>@endforeach</select>
        </x-ui.champ>
        <x-ui.champ label="Pour" nom="portee" requis>
            <select id="portee" name="portee" x-model="portee" class="{{ $champ }}"><option value="ecole">Toutes les classes</option><option value="niveau">Un niveau</option><option value="classe">Une classe</option></select>
        </x-ui.champ>
        <div>
            <div x-show="portee === 'niveau'" x-cloak>
                <x-ui.champ label="Niveau" nom="niveau" requis>
                    <select id="niveau" name="niveau" class="{{ $champ }}"><option value="">Choisir…</option>@foreach($niveaux as $n)<option @selected(old('niveau', $grille->niveau) === $n)>{{ $n }}</option>@endforeach</select>
                </x-ui.champ>
            </div>
            <div x-show="portee === 'classe'" x-cloak>
                <x-ui.champ label="Classe" nom="classe_id" requis>
                    <select id="classe_id" name="classe_id" class="{{ $champ }}"><option value="">Choisir…</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected((int) old('classe_id', $grille->classe_id) === $c->id)>{{ $c->nom }}</option>@endforeach</select>
                </x-ui.champ>
            </div>
        </div>
    </x-ui.section>

    <x-ui.section titre="Tranches" description="Le montant total est la somme des tranches. Chaque tranche a sa date limite : passé cette date, le reste dû compte comme un retard." :colonnes="1">
        <template x-for="(t, i) in tranches" :key="i">
            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-12">
                <div class="sm:col-span-4"><label :for="'l' + i" class="{{ \App\Support\Ui::ETIQUETTE }}">Nom</label><input :id="'l' + i" :name="`echeances[${i}][libelle]`" x-model="t.libelle" required maxlength="100" class="{{ $champ }}"></div>
                <div class="sm:col-span-3"><label :for="'m' + i" class="{{ \App\Support\Ui::ETIQUETTE }}">Montant ({{ $ecole->monnaie }})</label><input :id="'m' + i" :name="`echeances[${i}][montant]`" x-model="t.montant" type="number" min="1" step="1" required class="{{ $champ }}"></div>
                <div class="sm:col-span-4"><label :for="'d' + i" class="{{ \App\Support\Ui::ETIQUETTE }}">Date limite</label><input :id="'d' + i" :name="`echeances[${i}][date_limite]`" x-model="t.date_limite" type="date" required class="{{ $champ }}"></div>
                <div class="flex sm:col-span-1 sm:justify-end"><x-ui.action icone="supprimer" titre="Retirer la tranche" danger x-show="tranches.length > 1" @click="tranches.splice(i, 1)" /></div>
            </div>
        </template>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4 dark:border-white/10">
            <x-ui.bouton genre="secondaire" taille="petit" icone="plus" x-show="tranches.length < 12" @click="tranches.push({ libelle: 'Tranche ' + (tranches.length + 1), montant: '', date_limite: '' })">Ajouter une tranche</x-ui.bouton>
            <p class="text-sm text-gray-600 dark:text-gray-400">Total : <strong class="tabular-nums text-gray-900 dark:text-white" x-text="total()"></strong> {{ $ecole->monnaie }}</p>
        </div>
        @foreach(collect($errors->getMessages())->filter(fn ($m, $c) => str_starts_with($c, 'echeances'))->flatten()->unique() as $m)<p class="text-xs font-medium text-red-600 dark:text-red-400">{{ $m }}</p>@endforeach
    </x-ui.section>

    @if($grille->exists)<x-ui.alerte type="info">Les sommes dues seront recalculées. Les versements déjà reçus sont conservés.</x-ui.alerte>@endif
    <x-ui.pied-formulaire :annuler="route('finances.tarifs', ['annee' => $annee->id])">Enregistrer et appliquer</x-ui.pied-formulaire>
</form>
@endsection
