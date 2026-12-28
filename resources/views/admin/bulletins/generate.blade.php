@extends('layouts.app')

@php
    use App\Support\Ui;
    $anneeActive = $anneeScolaires->firstWhere('active', true)?->id;
    $listeClasses = $classes->map(fn ($c) => ['id' => $c->id, 'nom' => $c->nom, 'annee' => $c->annee_scolaire_id, 'inscrits' => $c->inscrits]);
@endphp

@section('title', 'Générer des bulletins')
@section('sous-titre', 'Un bulletin par élève de la classe, calculé à partir des notes de la période. Les bulletins déjà générés sont recalculés.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.bulletins.index')">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.bulletins.generateStore') }}" class="space-y-8"
      x-data="{ annee: @js((string) old('annee_scolaire_id', request('annee_scolaire_id', $anneeActive))), classe: @js((string) old('classe_id', request('classe_id'))), classes: @js($listeClasses),
                get classesAnnee() { return this.classes.filter(c => ! c.annee || String(c.annee) === this.annee) },
                get choisie() { return this.classes.find(c => String(c.id) === this.classe) } }">
    @csrf
    @if($errors->any())
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif

    <x-ui.section titre="Classe et période" description="Les appréciations écrites à la main sont conservées ; les rangs sont recalculés pour toute la classe.">
        <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" requis>
            <select id="annee_scolaire_id" name="annee_scolaire_id" x-model="annee" required class="{{ Ui::CHAMP }}">
                @foreach($anneeScolaires as $a)<option value="{{ $a->id }}">{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Classe" nom="classe_id" requis>
            <select id="classe_id" name="classe_id" x-model="classe" required class="{{ Ui::CHAMP }}">
                <option value="">Choisir…</option>
                <template x-for="c in classesAnnee" :key="c.id"><option :value="c.id" :selected="String(c.id) === classe" x-text="c.nom + ' · ' + c.inscrits + ' élève(s)'"></option></template>
            </select>
        </x-ui.champ>
        <x-ui.champ label="Période" nom="periode" requis>
            <select id="periode" name="periode" required class="{{ Ui::CHAMP }}">
                @foreach($periodes as $p)<option @selected(old('periode', request('periode')) === $p)>{{ $p }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Date du bulletin" nom="date_bulletin" requis>
            <input id="date_bulletin" type="date" name="date_bulletin" value="{{ old('date_bulletin', today()->toDateString()) }}" required class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <p class="text-sm text-gray-600 dark:text-gray-400 sm:col-span-full" x-show="choisie" x-cloak>
            <span x-text="choisie?.inscrits"></span> bulletin(s) seront générés en brouillon : vérifiez-les, puis publiez-les depuis la liste.
        </p>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="route('admin.bulletins.index')">Générer</x-ui.pied-formulaire>
</form>
@endsection
