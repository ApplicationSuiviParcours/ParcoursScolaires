@extends('layouts.app')

@php
    use App\Support\Ui;
    $a = $absence;
    $modification = $a->exists;
    $heure = fn ($h) => $h ? \Illuminate\Support\Carbon::parse($h)->format('H:i') : '';
    $retour = $modification ? route('admin.absences.byEleve', $a->eleve_id) : route('admin.absences.index');
    $listeEleves = $eleves->mapWithKeys(fn ($e) => [$e->id => $e->nom . ' ' . $e->prenom . ' · ' . $e->matricule]);
@endphp

@section('title', $modification ? 'Absence de ' . $a->eleve?->prenom . ' ' . $a->eleve?->nom : 'Nouvelle absence')
@section('sous-titre', $modification ? 'Le ' . $a->date_absence?->translatedFormat('l j F Y') . ($a->matiere ? ' · ' . $a->matiere->nom : '') : 'Les parents de l\'élève sont prévenus dès l\'enregistrement. Pour toute une classe, faites l\'appel.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$retour">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ $modification ? route('admin.absences.update', $a) : route('admin.absences.store') }}" class="space-y-8" x-data="{ justifiee: @js((bool) old('justifiee', $a->justifiee)) }">
    @csrf
    @if($modification) @method('PUT') @endif

    @if($errors->any())
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif

    <x-ui.section titre="Absence">
        <x-ui.champ label="Élève" nom="eleve_id" requis class="sm:col-span-full">
            <x-ui.choix nom="eleve_id" :options="$listeEleves" :valeur="old('eleve_id', $a->eleve_id)" requis texte="Chercher par nom ou matricule…" />
        </x-ui.champ>
        <x-ui.champ label="Matière" nom="matiere_id" requis>
            <select id="matiere_id" name="matiere_id" required class="{{ Ui::CHAMP }}"><option value="">Choisir…</option>
                @foreach($matieres as $m)<option value="{{ $m->id }}" @selected(old('matiere_id', $a->matiere_id) == $m->id)>{{ $m->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" requis>
            <select id="annee_scolaire_id" name="annee_scolaire_id" required class="{{ Ui::CHAMP }}">
                @foreach($anneeScolaires as $an)<option value="{{ $an->id }}" @selected(old('annee_scolaire_id', $a->annee_scolaire_id) == $an->id)>{{ $an->nom }}{{ $an->active ? ' (active)' : '' }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Date" nom="date_absence" requis>
            <input id="date_absence" type="date" name="date_absence" value="{{ old('date_absence', $a->date_absence?->toDateString()) }}" required max="{{ today()->toDateString() }}" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <div class="grid grid-cols-2 gap-4">
            <x-ui.champ label="De" nom="heure_debut"><input id="heure_debut" type="time" name="heure_debut" value="{{ old('heure_debut', $heure($a->heure_debut)) }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
            <x-ui.champ label="À" nom="heure_fin"><input id="heure_fin" type="time" name="heure_fin" value="{{ old('heure_fin', $heure($a->heure_fin)) }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
        </div>
    </x-ui.section>

    <x-ui.section titre="Justification" description="Une absence justifiée n'est plus signalée comme à régler." :colonnes="1" id="justification">
        <x-ui.interrupteur nom="justifiee" :valeur="(bool) old('justifiee', $a->justifiee)" modele="justifiee" label="Absence justifiée" />
        <x-ui.champ label="Motif" nom="motif" aide="Par exemple « certificat médical ». Visible par les parents.">
            <textarea id="motif" name="motif" rows="2" maxlength="500" class="{{ Ui::CHAMP }}">{{ old('motif', $a->motif) }}</textarea>
        </x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$retour">{{ $modification ? 'Enregistrer' : 'Enregistrer l\'absence' }}</x-ui.pied-formulaire>
</form>

@if($modification)
    <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 lg:gap-x-8">
        <form method="POST" action="{{ route('admin.absences.destroy', $a) }}" class="lg:col-span-2 lg:col-start-2" onsubmit="return confirm('Supprimer cette absence ?')">
            @csrf @method('DELETE')
            <x-ui.bouton genre="danger" taille="petit" type="submit">Supprimer l'absence</x-ui.bouton>
        </form>
    </div>
@endif
@endsection
