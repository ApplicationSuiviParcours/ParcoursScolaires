@extends('layouts.app')

@php
    use App\Support\Ui;
    $bareme = (float) ($evaluation->bareme ?: 20);
    $chiffre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $dejaNotes = $notesExistantes->count();
@endphp

@section('title', 'Saisie des notes')
@section('sous-titre', $evaluation->nom . ' · ' . collect([$evaluation->classe?->nom, $evaluation->matiere?->nom, 'noté sur ' . str_replace('.', ',', $chiffre($bareme)), 'coefficient ' . str_replace('.', ',', $chiffre($evaluation->coefficient))])->filter()->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.evaluations.show', $evaluation)">Voir l'évaluation</x-ui.bouton>
@endsection

@section('content')
@if($eleves->isEmpty())
    <x-ui.carte><x-ui.vide titre="Aucun élève inscrit dans cette classe" texte="Les élèves apparaîtront ici dès leur inscription." /></x-ui.carte>
@else
<form method="POST" action="{{ route('enseignant.notes.quick.store', $evaluation->id) }}"
      x-data="{ remplies: {{ $dejaNotes }} }" x-on:input="remplies = [...$el.querySelectorAll('input[data-note]')].filter(i => i.value !== '').length">
    @csrf
    <x-ui.carte serre>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-white/10">
            <p class="text-sm text-gray-600 dark:text-gray-400"><span class="font-semibold text-gray-900 dark:text-white" x-text="remplies">{{ $dejaNotes }}</span> note(s) sur {{ $eleves->count() }} élèves. Laissez vide pour un élève absent ou non noté.</p>
            <p class="text-xs text-gray-500">Touche Entrée : élève suivant</p>
        </div>
        <div class="overflow-x-auto">
            <table class="{{ Ui::TABLEAU }}">
                <thead class="{{ Ui::TETE }}"><tr>
                    <th class="{{ Ui::TH }}">Élève</th>
                    <th class="{{ Ui::TH }} w-32">Note / {{ str_replace('.', ',', $chiffre($bareme)) }}</th>
                    <th class="{{ Ui::TH }}">Appréciation <span class="font-normal normal-case text-gray-400">(facultatif)</span></th>
                </tr></thead>
                <tbody class="{{ Ui::LIGNES }}">
                    @foreach($eleves as $eleve)
                        @php $existante = $notesExistantes[$eleve->id] ?? null; @endphp
                        <tr>
                            <td class="{{ Ui::TD }}">
                                <p class="font-medium text-gray-900 dark:text-white">{{ $eleve->nom }} {{ $eleve->prenom }}</p>
                                <p class="text-xs text-gray-500">{{ $eleve->matricule }}</p>
                            </td>
                            <td class="{{ Ui::TD }}">
                                <label for="note-{{ $eleve->id }}" class="sr-only">Note de {{ $eleve->prenom }} {{ $eleve->nom }}</label>
                                <input id="note-{{ $eleve->id }}" data-note type="number" name="notes[{{ $eleve->id }}]" inputmode="decimal"
                                       value="{{ old('notes.' . $eleve->id, $existante ? $chiffre($existante->note) : '') }}"
                                       step="0.25" min="0" max="{{ $chiffre($bareme) }}" placeholder="—"
                                       class="{{ Ui::CHAMP }} w-24 text-center tabular-nums @error('notes.' . $eleve->id) border-red-500 @enderror"
                                       x-on:keydown.enter.prevent="(document.querySelectorAll('input[data-note]')[[...document.querySelectorAll('input[data-note]')].indexOf($el) + 1] ?? $el).focus()">
                                @error('notes.' . $eleve->id)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </td>
                            <td class="{{ Ui::TD }}">
                                <label for="obs-{{ $eleve->id }}" class="sr-only">Appréciation de {{ $eleve->prenom }} {{ $eleve->nom }}</label>
                                <input id="obs-{{ $eleve->id }}" type="text" name="observations[{{ $eleve->id }}]" maxlength="255"
                                       value="{{ old('observations.' . $eleve->id, $existante?->observation) }}" class="{{ Ui::CHAMP }}">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.carte>

    <div class="sticky bottom-0 z-10 -mx-4 mt-6 flex justify-end gap-3 border-t border-gray-200 bg-gray-50/90 px-4 py-3 backdrop-blur dark:border-white/10 dark:bg-[#0d1117]/90 sm:mx-0 sm:rounded-2xl sm:border">
        <x-ui.bouton genre="secondaire" :href="route('enseignant.evaluations.show', $evaluation)">Annuler</x-ui.bouton>
        <x-ui.bouton type="submit">Enregistrer les notes</x-ui.bouton>
    </div>
</form>
@endif
@endsection
