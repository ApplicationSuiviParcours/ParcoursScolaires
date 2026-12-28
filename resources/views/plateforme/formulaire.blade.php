@extends('layouts.app')

@section('title', $etablissement->exists ? 'Modifier l\'établissement' : 'Nouvel établissement')
@section('sous-titre', $etablissement->exists ? $etablissement->nom : 'L\'école reçoit ensuite son premier compte administrateur.')

@section('content')
<form method="POST" action="{{ $etablissement->exists ? route('plateforme.etablissements.update', $etablissement) : route('plateforme.etablissements.store') }}" class="space-y-8">
    @csrf
    @if($etablissement->exists) @method('PUT') @endif

    <x-ui.section titre="Identité" description="Telle qu'elle apparaît en haut des documents de l'école.">
        @include('etablissement._champs')
    </x-ui.section>

    <x-ui.section titre="Matricules" description="Le préfixe placé devant les matricules des élèves, des enseignants et des parents.">
        <x-ui.champ label="Préfixe des matricules" nom="prefixe_matricule" requis :aide="'2 à 10 lettres ou chiffres. Exemple : CSM donne CSM-' . date('Y') . 'B0001.' . ($etablissement->exists ? ' Un changement ne concerne que les prochains matricules.' : '')">
            <input id="prefixe_matricule" name="prefixe_matricule" value="{{ old('prefixe_matricule', $etablissement->prefixe_matricule) }}" required maxlength="10" class="{{ \App\Support\Ui::CHAMP }} font-mono uppercase">
        </x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$etablissement->exists ? route('plateforme.etablissements.show', $etablissement) : route('plateforme.etablissements.index')">Enregistrer</x-ui.pied-formulaire>
</form>
@endsection
