@extends('layouts.app')

@php
    use App\Support\Ui;
    $modification = $note->exists;
    $ev = $note->evaluation;
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $retour = $modification ? route('admin.evaluations.show', $note->evaluation_id) : (request('evaluation_id') ? route('admin.evaluations.show', request('evaluation_id')) : route('admin.notes.index'));
@endphp

@section('title', $modification ? 'Modifier la note' : 'Saisir une note')
@section('sous-titre', $modification ? ($note->eleve?->prenom . ' ' . $note->eleve?->nom . ' · ' . $ev?->nom) : 'Une note à la fois ; pour toute une classe, importez un fichier.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$retour">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ $modification ? route('admin.notes.update', $note) : route('admin.notes.store') }}" class="space-y-8"
      x-data="{ evaluation: @js((string) old('evaluation_id', $note->evaluation_id)), eleve: @js((string) old('eleve_id', $note->eleve_id)),
                evaluations: @js($evaluations), eleves: @js($eleves),
                get choisie() { return this.evaluations.find(e => String(e.id) === this.evaluation) },
                get elevesClasse() { const c = this.choisie?.classe; return c ? this.eleves.filter(e => e.classes.includes(c)) : [] } }">
    @csrf
    @if($modification) @method('PUT') @endif

    @if($errors->any())
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif

    @if($modification)
        <x-ui.section titre="Évaluation" description="L'élève et l'évaluation ne changent pas ; supprimez la note pour en saisir une autre.">
            <x-ui.info libelle="Élève">@if($note->eleve)<a href="{{ route('admin.notes.by-eleve', $note->eleve) }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ $note->eleve->nom }} {{ $note->eleve->prenom }}</a>@endif</x-ui.info>
            <x-ui.info libelle="Évaluation">@if($ev)<a href="{{ route('admin.evaluations.show', $ev) }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ $ev->nom }}</a>@endif</x-ui.info>
            <x-ui.info libelle="Matière · classe" :valeur="collect([$ev?->matiere?->nom, $ev?->classe?->nom])->filter()->implode(' · ')" />
            <x-ui.info libelle="Date" :valeur="$ev?->date_evaluation?->format('d/m/Y')" />
        </x-ui.section>
    @else
        <x-ui.section titre="Évaluation et élève" description="Seuls les élèves inscrits dans la classe de l'évaluation sont proposés." :colonnes="1">
            <x-ui.champ label="Évaluation" nom="evaluation_id" requis>
                <x-ui.choix nom="evaluation_id" x-model="evaluation" :options="$evaluations->pluck('libelle', 'id')" :valeur="old('evaluation_id', $note->evaluation_id)" requis texte="Chercher une évaluation…" />
            </x-ui.champ>
            <x-ui.champ label="Élève" nom="eleve_id" requis>
                <select id="eleve_id" name="eleve_id" x-model="eleve" required :disabled="! choisie" class="{{ Ui::CHAMP }} disabled:opacity-50">
                    <option value="" x-text="choisie ? 'Choisir…' : 'Choisissez d\'abord l\'évaluation'"></option>
                    <template x-for="e in elevesClasse" :key="e.id"><option :value="e.id" :selected="String(e.id) === eleve" x-text="e.libelle"></option></template>
                </select>
                <p x-show="choisie && ! elevesClasse.length" x-cloak class="mt-1 text-sm text-amber-700 dark:text-amber-400">Aucun élève n'est inscrit dans cette classe.</p>
            </x-ui.champ>
        </x-ui.section>
    @endif

    <x-ui.section titre="Note">
        <x-ui.champ label="Note" nom="note" requis>
            <div class="flex items-center gap-2">
                <div class="w-32"><input id="note" type="number" name="note" value="{{ old('note', $modification ? $note->note + 0 : '') }}" required min="0" step="0.25"
                       @if($modification) max="{{ $ev?->bareme ?: 20 }}" @else :max="choisie?.bareme ?? 20" @endif class="{{ Ui::CHAMP }}"></div>
                <span class="text-sm text-gray-500">sur @if($modification){{ $nombre($ev?->bareme ?: 20) }}@else<span x-text="choisie ? String(choisie.bareme).replace('.', ',') : '…'"></span>@endif</span>
            </div>
        </x-ui.champ>
        <x-ui.champ label="Observation" nom="observation" class="sm:col-span-full"><textarea id="observation" name="observation" rows="2" maxlength="500" class="{{ Ui::CHAMP }}">{{ old('observation', $note->observation) }}</textarea></x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$retour">{{ $modification ? 'Enregistrer' : 'Enregistrer la note' }}</x-ui.pied-formulaire>
</form>
@endsection
