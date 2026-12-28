@extends('layouts.app')

@php
    use App\Support\Ui;
    $e = $emploi;
    $modification = $e->exists;
    $retour = route('admin.emploi_du_temps.index', array_filter(['classe_id' => $e->classe_id, 'annee_scolaire_id' => $e->annee_scolaire_id]));
    $heure = fn ($h) => mb_substr($h ?? '', 0, 5);
@endphp

@section('title', $modification ? 'Modifier le cours' : 'Ajouter un cours')
@section('sous-titre', $modification ? collect([$e->matiere?->nom, $e->classe?->nom, \App\Models\EmploiDuTemps::JOURS[(int) $e->jour] ?? null])->filter()->implode(' · ') : 'Un créneau de la semaine type. L\'enseignant, la classe et la salle ne peuvent pas être pris deux fois au même moment.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$retour">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ $modification ? route('admin.emploi_du_temps.update', $e) : route('admin.emploi_du_temps.store') }}" class="space-y-8">
    @csrf
    @if($modification) @method('PUT') @endif

    @error('conflict')<x-ui.alerte type="erreur" titre="Créneau déjà pris">{{ $message }}</x-ui.alerte>@enderror
    @if($errors->any() && ! $errors->has('conflict'))
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif

    <x-ui.section titre="Cours" description="Qui enseigne quoi, à quelle classe.">
        <x-ui.champ label="Classe" nom="classe_id" requis>
            <select id="classe_id" name="classe_id" required class="{{ Ui::CHAMP }}"><option value="">Choisir…</option>
                @foreach($classes as $c)<option value="{{ $c->id }}" @selected(old('classe_id', $e->classe_id) == $c->id)>{{ $c->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Matière" nom="matiere_id" requis>
            <select id="matiere_id" name="matiere_id" required class="{{ Ui::CHAMP }}"><option value="">Choisir…</option>
                @foreach($matieres as $m)<option value="{{ $m->id }}" @selected(old('matiere_id', $e->matiere_id) == $m->id)>{{ $m->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Enseignant" nom="enseignant_id" requis>
            <select id="enseignant_id" name="enseignant_id" required class="{{ Ui::CHAMP }}"><option value="">Choisir…</option>
                @foreach($enseignants as $en)<option value="{{ $en->id }}" @selected(old('enseignant_id', $e->enseignant_id) == $en->id)>{{ $en->nom }} {{ $en->prenom }}{{ $en->specialite ? ' · ' . $en->specialite : '' }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" requis>
            <select id="annee_scolaire_id" name="annee_scolaire_id" required class="{{ Ui::CHAMP }}">
                @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected(old('annee_scolaire_id', $e->annee_scolaire_id) == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
            </select>
        </x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Créneau" :colonnes="2">
        <x-ui.champ label="Jour" nom="jour" requis class="sm:col-span-full">
            <div class="flex flex-wrap gap-2">
                @foreach(\App\Models\EmploiDuTemps::JOURS as $n => $j)
                    <label class="cursor-pointer rounded-lg border border-gray-300 px-3 py-2 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-500 text-sm text-gray-700 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700 dark:border-white/15 dark:text-gray-300 dark:has-[:checked]:bg-primary-500/10 dark:has-[:checked]:text-primary-300">
                        <input type="radio" name="jour" value="{{ $n }}" required @checked((int) old('jour', $e->jour) === $n) class="sr-only"> {{ $j }}
                    </label>
                @endforeach
            </div>
        </x-ui.champ>
        <x-ui.champ label="Début" nom="heure_debut" requis><input id="heure_debut" type="time" name="heure_debut" value="{{ old('heure_debut', $heure($e->heure_debut)) }}" required class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Fin" nom="heure_fin" requis><input id="heure_fin" type="time" name="heure_fin" value="{{ old('heure_fin', $heure($e->heure_fin)) }}" required class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Salle" nom="salle" aide="Facultatif. Une salle ne peut pas accueillir deux cours à la fois."><input id="salle" name="salle" value="{{ old('salle', $e->salle) }}" maxlength="50" class="{{ Ui::CHAMP }}"></x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$retour">{{ $modification ? 'Enregistrer' : 'Ajouter le cours' }}</x-ui.pied-formulaire>
</form>
@endsection
