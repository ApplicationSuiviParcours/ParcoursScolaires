@extends('layouts.app')

@php
    use App\Support\Ui;
    $r = $reinscription;
    $modification = $r->exists;
    $retour = $modification ? route('admin.reinscriptions.show', $r) : route('admin.reinscriptions.index');
    $aide = [
        'en_attente' => 'L\'élève n\'est pas encore placé dans la classe.',
        'confirmee' => 'L\'élève est inscrit dans la classe, ou le sera à l\'activation de l\'année.',
        'annulee' => 'L\'élève ne revient pas.',
    ];
@endphp

@section('title', $modification ? 'Modifier la réinscription' : 'Nouvelle réinscription')
@section('sous-titre', $modification ? ($r->eleve?->prenom . ' ' . $r->eleve?->nom . ' · ' . $r->anneeScolaire?->nom) : 'Pour un nouvel élève, passez plutôt par « Nouvelle inscription ».')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$retour">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ $modification ? route('admin.reinscriptions.update', $r) : route('admin.reinscriptions.store') }}" class="space-y-8"
      x-data="{ annee: @js((string) old('annee_scolaire_id', $r->annee_scolaire_id)), classe: @js((string) old('classe_id', $r->classe_id)), classes: @js($classes),
                get classesAnnee() { return this.classes.filter(c => ! c.annee || String(c.annee) === this.annee) } }">
    @csrf
    @if($modification) @method('PUT') @endif

    @if($errors->any())
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif

    <x-ui.section titre="Élève et année" :description="$modification ? 'L\'élève et l\'année ne changent pas ; supprimez la réinscription pour en créer une autre.' : 'Une seule réinscription par élève et par année.'">
        @if($modification)
            <x-ui.info libelle="Élève" :valeur="$r->eleve ? $r->eleve->nom . ' ' . $r->eleve->prenom . ' · ' . $r->eleve->matricule : null" />
            <x-ui.info libelle="Année scolaire" :valeur="$r->anneeScolaire?->nom" />
        @else
            <x-ui.champ label="Élève" nom="eleve_id" requis class="sm:col-span-full">
                <x-ui.choix nom="eleve_id" :options="$eleves->mapWithKeys(fn ($e) => [$e->id => $e->nom . ' ' . $e->prenom . ' · ' . $e->matricule])" :valeur="old('eleve_id', $r->eleve_id)" requis texte="Chercher par nom ou matricule…" />
            </x-ui.champ>
            <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" requis>
                <select id="annee_scolaire_id" name="annee_scolaire_id" x-model="annee" required class="{{ Ui::CHAMP }}">
                    @foreach($anneesScolaires as $a)<option value="{{ $a->id }}">{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
                </select>
            </x-ui.champ>
        @endif
    </x-ui.section>

    <x-ui.section titre="Classe et statut" description="Seules les classes de l'année choisie sont proposées.">
        <x-ui.champ label="Classe" nom="classe_id" requis>
            <select id="classe_id" name="classe_id" x-model="classe" required class="{{ Ui::CHAMP }}">
                <option value="">Choisir…</option>
                <template x-for="c in classesAnnee" :key="c.id"><option :value="c.id" :selected="String(c.id) === classe" x-text="c.nom"></option></template>
            </select>
        </x-ui.champ>
        <x-ui.champ label="Date" nom="date_reinscription" requis>
            <input id="date_reinscription" type="date" name="date_reinscription" value="{{ old('date_reinscription', $r->date_reinscription?->toDateString()) }}" required class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Statut" nom="statut" requis class="sm:col-span-full">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach($statuts as $code => $libelle)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-300 p-3 text-sm has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 dark:border-white/15 dark:has-[:checked]:bg-primary-500/10">
                        <input type="radio" name="statut" value="{{ $code }}" required @checked(old('statut', $r->statut) === $code) class="mt-0.5 h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span><span class="block font-medium text-gray-900 dark:text-white">{{ $libelle }}</span><span class="text-gray-500">{{ $aide[$code] ?? '' }}</span></span>
                    </label>
                @endforeach
            </div>
        </x-ui.champ>
        <x-ui.champ label="Observation" nom="observation" class="sm:col-span-full"><textarea id="observation" name="observation" rows="2" maxlength="1000" class="{{ Ui::CHAMP }}">{{ old('observation', $r->observation) }}</textarea></x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$retour">{{ $modification ? 'Enregistrer les modifications' : 'Réinscrire' }}</x-ui.pied-formulaire>
</form>
@endsection
