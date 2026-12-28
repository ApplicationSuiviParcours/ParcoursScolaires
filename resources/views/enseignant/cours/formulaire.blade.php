@extends('layouts.app')
@section('title', $cours->exists ? 'Modifier le cours' : 'Nouveau cours')
@section('sous-titre', $cours->exists ? $cours->titre : 'Un support en PDF pour vos élèves, lisible sur l\'application mobile.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$cours->exists ? route('enseignant.cours.show', $cours) : route('enseignant.cours.index')">Retour</x-ui.bouton>
@endsection
@php
    $champ = \App\Support\Ui::CHAMP;
    $etiquette = \App\Support\Ui::ETIQUETTE;
    $action = old('action', match ($cours->exists ? $cours->etat : 'nouveau') { 'brouillon' => 'brouillon', 'programme' => 'programmer', default => 'publier' });
    $choisies = array_map('intval', (array) old('classes', $cours->exists ? $cours->classes->pluck('id')->all() : []));
@endphp
@section('content')
<div class="max-w-3xl">
    <form method="POST" enctype="multipart/form-data" action="{{ $cours->exists ? route('enseignant.cours.update', $cours) : route('enseignant.cours.store') }}" class="{{ \App\Support\Ui::CARTE }}"
          x-data="{
            matieres: @js($matieres), matiere: @js((int) old('matiere_id', $cours->matiere_id ?? $matieres[0]['id'])), classes: @js($choisies), action: @js($action), erreur: '', envoi: false,
            courante() { return this.matieres.find(m => m.id === Number(this.matiere)) ?? { classes: [], chapitres: [] } },
            verifier(e) {
                const f = e.target.files[0]; this.erreur = '';
                if (f && !/\.pdf$/i.test(f.name)) this.erreur = 'Seuls les fichiers PDF sont acceptés.';
                else if (f && f.size > {{ \App\Services\CoursService::tailleMax() }}) this.erreur = 'Le fichier ne doit pas dépasser {{ \App\Services\CoursService::tailleMaxLisible() }}.';
                if (this.erreur) e.target.value = '';
            } }" @submit="envoi = true">
        @csrf @if($cours->exists) @method('PUT') @endif
        <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            @if($cours->etat === 'masque' && $cours->exists)<p class="sm:col-span-2 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-900 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">Masqué par l'administration : {{ $cours->masque_motif }}</p>@endif
            <div>
                <label for="matiere_id" class="{{ $etiquette }}">Matière</label>
                <select id="matiere_id" name="matiere_id" required x-model.number="matiere" @change="classes = []" class="{{ $champ }}">@foreach($matieres as $m)<option value="{{ $m['id'] }}">{{ $m['nom'] }}</option>@endforeach</select>
                @error('matiere_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <fieldset>
                <legend class="{{ $etiquette }}">Classes</legend>
                <div class="flex flex-wrap gap-x-4 gap-y-2 pt-1">
                    <template x-for="c in courante().classes" :key="c.id">
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" name="classes[]" :value="c.id" x-model.number="classes" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5"> <span x-text="c.nom"></span></label>
                    </template>
                </div>
                @error('classes')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                @error('classes.*')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </fieldset>
            <div class="sm:col-span-2">
                <label for="titre" class="{{ $etiquette }}">Titre</label>
                <input id="titre" name="titre" required maxlength="150" value="{{ old('titre', $cours->titre) }}" class="{{ $champ }}">
                @error('titre')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="chapitre" class="{{ $etiquette }}">Chapitre (facultatif)</label>
                <input id="chapitre" name="chapitre" list="chapitres" maxlength="150" value="{{ old('chapitre', $cours->chapitre?->titre) }}" class="{{ $champ }}">
                <datalist id="chapitres"><template x-for="t in courante().chapitres" :key="t"><option :value="t"></option></template></datalist>
                <p class="mt-1 text-xs text-gray-500">Choisissez un chapitre existant ou écrivez-en un nouveau.</p>
                @error('chapitre')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="periode" class="{{ $etiquette }}">Période (facultatif)</label>
                <select id="periode" name="periode" class="{{ $champ }}"><option value="">Toute l'année</option>@foreach(\App\Models\Etablissement::courant()->periodes() as $p)<option @selected(old('periode', $cours->periode) === $p)>{{ $p }}</option>@endforeach</select>
                @error('periode')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="description" class="{{ $etiquette }}">Description (facultatif)</label>
                <textarea id="description" name="description" rows="3" maxlength="2000" class="{{ $champ }}">{{ old('description', $cours->description) }}</textarea>
                @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="fichier" class="{{ $etiquette }}">{{ $cours->exists ? 'Remplacer le fichier PDF' : 'Fichier PDF' }}</label>
                <input id="fichier" name="fichier" type="file" accept="application/pdf,.pdf" @required(!$cours->exists) @change="verifier($event)" class="{{ $champ }}">
                <p class="mt-1 text-xs text-gray-500">{{ $cours->exists ? "Fichier actuel : $cours->fichier_nom ($cours->taille_lisible). " : '' }}Taille maximale : {{ \App\Services\CoursService::tailleMaxLisible() }}.</p>
                <p x-show="erreur" x-cloak x-text="erreur" role="alert" class="mt-1 text-sm text-red-600"></p>
                @error('fichier')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <fieldset class="sm:col-span-2 space-y-2">
                <legend class="{{ $etiquette }}">Publication</legend>
                @foreach(['publier' => 'Publier maintenant', 'programmer' => 'Publier à une date choisie', 'brouillon' => 'Garder en brouillon, invisible des élèves'] as $v => $l)
                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="radio" name="action" value="{{ $v }}" x-model="action" class="h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5"> {{ $v === 'publier' && $cours->exists && $cours->etat === 'publie' ? 'Laisser publié' : $l }}</label>
                @endforeach
                <div x-show="action === 'programmer'" x-cloak><input type="datetime-local" name="publie_le" aria-label="Date de publication" :required="action === 'programmer'" :disabled="action !== 'programmer'" value="{{ old('publie_le', $cours->etat === 'programme' ? $cours->publie_le->format('Y-m-d\TH:i') : '') }}" class="{{ $champ }} sm:w-64"></div>
                @error('publie_le')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </fieldset>
        </div>
        <div class="px-5 sm:px-6 py-4 border-t border-gray-100 dark:border-white/10 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-ui.bouton genre="secondaire" :href="$cours->exists ? route('enseignant.cours.show', $cours) : route('enseignant.cours.index')">Annuler</x-ui.bouton>
            <button :disabled="envoi" class="disabled:opacity-60 inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400" x-text="envoi ? 'Envoi en cours…' : 'Enregistrer'">Enregistrer</button>
        </div>
    </form>
</div>
@endsection
