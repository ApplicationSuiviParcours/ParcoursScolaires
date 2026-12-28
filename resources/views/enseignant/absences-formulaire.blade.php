{{-- Signaler une absence (rattrapage) ou la modifier : un seul formulaire --}}
@extends('layouts.app')

@php
    use App\Support\Ui;
    $modification = $absence->exists;
    $heure = fn ($h) => $h ? \Illuminate\Support\Carbon::parse($h)->format('H:i') : '';
    $eleveChoisi = old('eleve_id', $absence->eleve_id);
    $jours = \App\Services\AppelService::JOURS_RATTRAPAGE;
    // Une absence notée dans une autre matière se consulte et se justifie, mais seul son professeur la modifie
    $modifiable = ! $modification || $matieres->contains('id', $absence->matiere_id);
@endphp

@section('title', $modification ? ($modifiable ? 'Modifier l\'absence' : 'Absence') : 'Signaler une absence')
@section('sous-titre', $modification
    ? trim($absence->eleve?->nom . ' ' . $absence->eleve?->prenom) . ' · ' . $absence->date_absence?->translatedFormat('l d F Y')
    : 'Pour un oubli pendant l\'appel. Pour toute la classe, utilisez plutôt « Faire l\'appel ».')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.absences.index')">Retour</x-ui.bouton>
@endsection

@section('content')
<div class="max-w-3xl space-y-6">
@if(! $modifiable)
    <x-ui.carte titre="L'absence" :sous-titre="'Notée ' . ($absence->matiere ? 'en ' . $absence->matiere->nom : 'sans matière') . ' : seul le professeur concerné ou l\'administration peut la modifier.'">
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
            <div><dt class="text-gray-500">Élève</dt><dd class="font-medium text-gray-900 dark:text-white">{{ $absence->eleve?->nom }} {{ $absence->eleve?->prenom }}</dd></div>
            <div><dt class="text-gray-500">Date</dt><dd class="font-medium text-gray-900 dark:text-white">{{ $absence->date_absence?->translatedFormat('d/m/Y') }}</dd></div>
            <div><dt class="text-gray-500">Horaire</dt><dd class="font-medium text-gray-900 dark:text-white">{{ $heure($absence->heure_debut) ?: '—' }}{{ $absence->heure_fin ? ' – ' . $heure($absence->heure_fin) : '' }}</dd></div>
        </dl>
    </x-ui.carte>

    <x-ui.carte titre="Justification" id="justification" class="scroll-mt-6">
        @if($absence->justifiee)
            <x-ui.alerte type="succes">Absence justifiée{{ $absence->motif ? ' : ' . $absence->motif : '.' }}</x-ui.alerte>
        @else
            <form method="POST" action="{{ route('enseignant.absences.justify', $absence->id) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf @method('PUT')
                <x-ui.champ label="Motif donné par la famille" nom="motif" requis class="flex-1">
                    <input id="motif" name="motif" required maxlength="255" value="{{ old('motif', $absence->motif) }}" placeholder="Ex. : maladie" class="{{ Ui::CHAMP }}">
                </x-ui.champ>
                <x-ui.bouton type="submit">Justifier</x-ui.bouton>
            </form>
        @endif
    </x-ui.carte>
@else
<form method="POST" action="{{ $modification ? route('enseignant.absences.update', $absence->id) : route('enseignant.absences.store') }}">
    @csrf
    @if($modification) @method('PUT') @endif

    @error('error')<x-ui.alerte type="erreur" class="mb-6">{{ $message }}</x-ui.alerte>@enderror
    @if($classes->isEmpty())
        <x-ui.alerte type="attention" class="mb-6">Aucune classe ne vous est encore confiée : l'administration doit d'abord vous affecter à vos classes et matières.</x-ui.alerte>
    @endif

    <x-ui.carte titre="L'absence">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-ui.champ label="Élève" nom="eleve_id" requis class="sm:col-span-2">
                <select id="eleve_id" name="eleve_id" required class="{{ Ui::CHAMP }}">
                    <option value="">Choisir…</option>
                    @foreach($classes as $classe)
                        @if($classe->eleves->isNotEmpty() && (! $classeChoisie || $classeChoisie == $classe->id || $modification))
                            <optgroup label="{{ $classe->nom }}">
                                @foreach($classe->eleves as $eleve)
                                    <option value="{{ $eleve->id }}" @selected($eleveChoisi == $eleve->id)>{{ $eleve->nom }} {{ $eleve->prenom }}{{ $eleve->matricule ? ' · ' . $eleve->matricule : '' }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </x-ui.champ>

            <x-ui.champ label="Matière" nom="matiere_id" requis>
                <select id="matiere_id" name="matiere_id" required class="{{ Ui::CHAMP }}">
                    <option value="">Choisir…</option>
                    @foreach($matieres as $matiere)<option value="{{ $matiere->id }}" @selected(old('matiere_id', $absence->matiere_id) == $matiere->id)>{{ $matiere->nom }}</option>@endforeach
                </select>
            </x-ui.champ>

            <x-ui.champ label="Date" nom="date_absence" requis :aide="$modification ? null : 'Aujourd\'hui ou les ' . $jours . ' derniers jours.'">
                <input id="date_absence" type="date" name="date_absence" required max="{{ today()->toDateString() }}"
                       @unless($modification) min="{{ today()->subDays($jours)->toDateString() }}" @endunless
                       value="{{ old('date_absence', $absence->date_absence?->toDateString()) }}" class="{{ Ui::CHAMP }}">
            </x-ui.champ>

            <x-ui.champ label="De" nom="heure_debut" requis>
                <input id="heure_debut" type="time" name="heure_debut" required value="{{ old('heure_debut', $heure($absence->heure_debut)) }}" class="{{ Ui::CHAMP }}">
            </x-ui.champ>

            <x-ui.champ label="À" nom="heure_fin" requis>
                <input id="heure_fin" type="time" name="heure_fin" required value="{{ old('heure_fin', $heure($absence->heure_fin)) }}" class="{{ Ui::CHAMP }}">
            </x-ui.champ>
        </div>
    </x-ui.carte>

    <x-ui.carte titre="Justification" id="justification" class="mt-6 scroll-mt-6">
        <div class="space-y-5">
            <label class="flex items-start gap-3">
                <input type="checkbox" name="justifie" value="1" @checked(old('justifie', $absence->justifiee)) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5">
                <span>
                    <span class="block text-sm font-medium text-gray-900 dark:text-white">Absence justifiée</span>
                    <span class="block text-xs text-gray-500">Cochez quand la famille a donné un motif valable (mot, certificat…).</span>
                </span>
            </label>
            <x-ui.champ label="Motif" nom="motif" aide="Facultatif. Ex. : maladie, rendez-vous médical…">
                <input id="motif" name="motif" maxlength="255" value="{{ old('motif', $absence->motif) }}" class="{{ Ui::CHAMP }}">
            </x-ui.champ>
        </div>
    </x-ui.carte>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.bouton genre="secondaire" :href="route('enseignant.absences.index')">Annuler</x-ui.bouton>
        <x-ui.bouton type="submit">{{ $modification ? 'Enregistrer' : 'Signaler l\'absence' }}</x-ui.bouton>
    </div>
</form>
@endif

@if($modification && $modifiable)
    <x-ui.carte titre="Supprimer l'absence" sous-titre="En cas d'erreur : l'élève sera compté présent.">
        <form method="POST" action="{{ route('enseignant.absences.destroy', $absence->id) }}" onsubmit="return confirm('Supprimer cette absence ?')">
            @csrf @method('DELETE')
            <x-ui.bouton genre="danger" type="submit" taille="petit">Supprimer l'absence</x-ui.bouton>
        </form>
    </x-ui.carte>
@endif
</div>
@endsection
