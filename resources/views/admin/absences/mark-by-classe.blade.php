@extends('layouts.app')

@php
    use App\Support\Ui;
    $classe = $classes->firstWhere('id', $classeId);
    $pret = $classeId && $anneeScolaireId;
    $parametres = array_filter(['classe_id' => $classeId, 'annee_scolaire_id' => $anneeScolaireId, 'date' => $date, 'matiere_id' => $matiereId]);
@endphp

@section('title', 'Faire l\'appel')
@section('sous-titre', 'Cochez les absents d\'une classe ; enregistrer remplace l\'appel déjà fait pour ce jour et ce cours.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.absences.index')">Toutes les absences</x-ui.bouton>
    @if($pret && $eleves->isNotEmpty())<x-ui.bouton genre="secondaire" :href="route('admin.presences_rapides.print', $parametres)" target="_blank">Imprimer la feuille</x-ui.bouton>@endif
@endsection

@section('content')
<form method="GET" class="{{ Ui::CARTE }} mb-6 grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <x-ui.champ label="Classe" nom="classe_id">
        <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Choisir…</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" @selected($classeId == $c->id)>{{ $c->nom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Date" nom="date">
        <input id="date" type="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
    </x-ui.champ>
    @if($isPrimaire)
        <x-ui.info libelle="Cours" valeur="Journée entière (classe du primaire)" />
    @else
        <x-ui.champ label="Matière" nom="matiere_id">
            <select id="matiere_id" name="matiere_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Journée entière</option>
                @foreach($matieres as $m)<option value="{{ $m->id }}" @selected($matiereId == $m->id)>{{ $m->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
    @endif
    <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
        <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected($anneeScolaireId == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
        </select>
    </x-ui.champ>
    @if($enseignantId)<input type="hidden" name="enseignant_id" value="{{ $enseignantId }}">@endif
    <noscript><x-ui.bouton type="submit">Afficher</x-ui.bouton></noscript>
</form>

@if(! $pret)
    <x-ui.carte><x-ui.vide titre="Choisissez une classe" texte="La liste des élèves inscrits s'affiche ; il suffit de cocher les absents." /></x-ui.carte>
@elseif($eleves->isEmpty())
    <x-ui.carte><x-ui.vide titre="Aucun élève inscrit" texte="Cette classe n'a pas d'élève inscrit pour cette année." /></x-ui.carte>
@else
    <form method="POST" action="{{ route('admin.presences_rapides.store') }}" class="grid grid-cols-1 gap-6 lg:grid-cols-3"
          x-data="{ absents: @js($absentsExistants->map(fn ($id) => (string) $id)->values()), total: {{ $eleves->count() }} }">
        @csrf
        @foreach(['classe_id' => $classeId, 'annee_scolaire_id' => $anneeScolaireId, 'date' => $date, 'matiere_id' => $matiereId, 'enseignant_id' => $enseignantId] as $nom => $v)
            @if($v)<input type="hidden" name="{{ $nom }}" value="{{ $v }}">@endif
        @endforeach

        <div class="{{ Ui::CARTE }} overflow-hidden lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-white/10">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $classe?->nom }} · {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l j F') }}</h2>
                <div class="flex items-center gap-3 text-sm">
                    <span><span class="font-semibold tabular-nums text-gray-900 dark:text-white" x-text="total - absents.length"></span> présent(s)</span>
                    <span><span class="font-semibold tabular-nums text-amber-600 dark:text-amber-400" x-text="absents.length"></span> absent(s)</span>
                    <button type="button" @click="absents = []" class="font-medium text-primary-700 hover:underline dark:text-primary-300">Tous présents</button>
                </div>
            </div>
            @if($absentsExistants->isNotEmpty())
                <p class="border-b border-gray-100 bg-gray-50/60 px-4 py-2 text-xs text-gray-500 dark:border-white/10 dark:bg-white/[0.02]">L'appel a déjà été fait : les absents enregistrés sont cochés.</p>
            @endif
            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach($eleves as $eleve)
                    <li>
                        <label class="flex cursor-pointer items-center gap-3 px-4 py-2.5 hover:bg-gray-50/70 dark:hover:bg-white/[0.02]" :class="absents.includes('{{ $eleve->id }}') && 'bg-amber-50/70 dark:bg-amber-500/5'">
                            <input type="checkbox" name="eleve_ids_absents[]" value="{{ $eleve->id }}" x-model="absents" class="h-4 w-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                            @if($eleve->photo)<img src="{{ Storage::url($eleve->photo) }}" alt="" class="h-8 w-8 rounded-full object-cover">
                            @else<span class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300" aria-hidden="true">{{ mb_strtoupper(mb_substr($eleve->prenom, 0, 1) . mb_substr($eleve->nom, 0, 1)) }}</span>@endif
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-gray-900 dark:text-white">{{ $eleve->nom }} {{ $eleve->prenom }}</span>
                                <span class="text-xs text-gray-500">{{ $eleve->matricule }}</span>
                            </span>
                            <span x-show="absents.includes('{{ $eleve->id }}')" x-cloak><x-ui.badge couleur="orange">Absent</x-ui.badge></span>
                            <span x-show="! absents.includes('{{ $eleve->id }}')"><x-ui.badge couleur="vert">Présent</x-ui.badge></span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="space-y-6">
            <x-ui.carte titre="Détails" sous-titre="Appliqués à tous les absents cochés.">
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.champ label="De" nom="heure_debut"><input id="heure_debut" type="time" name="heure_debut" value="{{ old('heure_debut', request('heure_debut', '08:00')) }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                        <x-ui.champ label="À" nom="heure_fin"><input id="heure_fin" type="time" name="heure_fin" value="{{ old('heure_fin', request('heure_fin')) }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    </div>
                    <x-ui.champ label="Motif" nom="motif"><input id="motif" name="motif" value="{{ old('motif') }}" maxlength="500" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.interrupteur nom="justifiee" :valeur="(bool) request('justifiee')" label="Absences justifiées" />
                </div>
            </x-ui.carte>
            <x-ui.bouton type="submit" class="w-full justify-center">Enregistrer l'appel</x-ui.bouton>
        </div>
    </form>
@endif
@endsection
