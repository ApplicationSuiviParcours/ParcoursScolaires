@extends('layouts.app')

@php
    use App\Support\Ui;
    $evaluation = $note->evaluation;
    $bareme = (float) ($evaluation->bareme ?: 20);
    $chiffre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
@endphp

@section('title', 'Modifier une note')
@section('sous-titre', trim($note->eleve?->nom . ' ' . $note->eleve?->prenom) . ' · ' . $evaluation->nom)
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.evaluations.show', $evaluation)">Retour à l'évaluation</x-ui.bouton>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">
    <form method="POST" action="{{ route('enseignant.notes.update', $note->id) }}">
        @csrf @method('PUT')
        <x-ui.carte :titre="$evaluation->nom" :sous-titre="collect([$evaluation->classe?->nom, $evaluation->matiere?->nom, $evaluation->date_evaluation?->format('d/m/Y'), 'noté sur ' . str_replace('.', ',', $chiffre($bareme))])->filter()->implode(' · ')">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-[10rem_1fr]">
                <x-ui.champ :label="'Note / ' . str_replace('.', ',', $chiffre($bareme))" nom="note" requis>
                    <input id="note" name="note" type="number" step="0.25" min="0" max="{{ $chiffre($bareme) }}" required inputmode="decimal"
                           value="{{ old('note', $chiffre($note->note)) }}" class="{{ Ui::CHAMP }} text-center text-lg font-semibold tabular-nums">
                </x-ui.champ>
                <x-ui.champ label="Appréciation" nom="observation" aide="Facultatif ; visible sur le relevé.">
                    <input id="observation" name="observation" maxlength="255" value="{{ old('observation', $note->observation) }}" class="{{ Ui::CHAMP }}">
                </x-ui.champ>
            </div>
        </x-ui.carte>
        <div class="mt-6 flex justify-end gap-3">
            <x-ui.bouton genre="secondaire" :href="route('enseignant.evaluations.show', $evaluation)">Annuler</x-ui.bouton>
            <x-ui.bouton type="submit">Enregistrer</x-ui.bouton>
        </div>
    </form>

    <x-ui.carte titre="Supprimer la note" sous-titre="L'élève apparaîtra de nouveau comme « sans note ».">
        <form method="POST" action="{{ route('enseignant.notes.destroy', $note->id) }}" onsubmit="return confirm('Supprimer cette note ?')">
            @csrf @method('DELETE')
            <x-ui.bouton genre="danger" type="submit" taille="petit">Supprimer la note</x-ui.bouton>
        </form>
    </x-ui.carte>
</div>
@endsection
