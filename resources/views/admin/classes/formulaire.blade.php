@extends('layouts.app')

@php
    use App\Support\Ui;
    $modification = $classe->exists;
    $valeur = fn (string $champ) => old($champ, $classe->{$champ});
    $anneeDefaut = $classe->annee_scolaire_id ?? $anneesScolaires->firstWhere('active', true)?->id;
    $niveaux = \App\Models\Classe::NIVEAUX;
    if ($classe->niveau && ! in_array($classe->niveau, $niveaux, true)) { $niveaux[] = $classe->niveau; }
@endphp

@section('title', $modification ? 'Modifier la classe ' . $classe->nom : 'Nouvelle classe')
@section('sous-titre', 'Une classe appartient à une année scolaire ; elle se duplique d\'une année à l\'autre.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$modification ? route('admin.classes.show', $classe) : route('admin.classes.index')">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ $modification ? route('admin.classes.update', $classe) : route('admin.classes.store') }}" class="space-y-8">
    @csrf
    @if($modification) @method('PUT') @endif

    <x-ui.section titre="La classe" description="Le nom est celui affiché partout : listes, bulletins, cartes scolaires.">
        <x-ui.champ label="Nom" nom="nom" requis>
            <input id="nom" name="nom" value="{{ $valeur('nom') }}" required maxlength="255" placeholder="Ex. : 6ème A" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" requis>
            <select id="annee_scolaire_id" name="annee_scolaire_id" required class="{{ Ui::CHAMP }}">
                @foreach($anneesScolaires as $a)<option value="{{ $a->id }}" @selected(old('annee_scolaire_id', $anneeDefaut) == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Niveau" nom="niveau" requis>
            <select id="niveau" name="niveau" required class="{{ Ui::CHAMP }}">
                <option value="">Choisir…</option>
                @foreach($niveaux as $n)<option @selected($valeur('niveau') === $n)>{{ $n }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Série" nom="serie" aide="Pour le second cycle seulement.">
            <select id="serie" name="serie" class="{{ Ui::CHAMP }}">
                <option value="">Aucune</option>
                @foreach(\App\Models\Classe::SERIES as $s)<option @selected($valeur('serie') === $s)>{{ $s }}</option>@endforeach
            </select>
        </x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Capacité" description="Le nombre de places. Au-delà, l'inscription prévient qu'elle est pleine." :colonnes="1">
        <x-ui.champ label="Nombre de places" nom="capacite" requis>
            <input id="capacite" type="number" name="capacite" value="{{ $valeur('capacite') ?? 40 }}" required min="1" max="60" class="{{ Ui::CHAMP }} sm:w-40">
        </x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$modification ? route('admin.classes.show', $classe) : route('admin.classes.index')">
        {{ $modification ? 'Enregistrer' : 'Créer la classe' }}
    </x-ui.pied-formulaire>
</form>
@endsection
