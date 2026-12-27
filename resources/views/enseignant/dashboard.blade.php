@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('sous-titre', 'Bonjour ' . ($enseignant->prenom ?: $enseignant->nom) . ', voici votre journée et ce qui reste à faire.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.absences.create')">Faire l'appel</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('enseignant.evaluations.create')">Nouvelle évaluation</x-ui.bouton>
@endsection

@section('content')
@php
    $seuil = \App\Models\Etablissement::courant()->seuil_sur20;
    $jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi'];
    $heure = fn ($h) => substr((string) $h, 0, 5);
@endphp

<div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-6">
    <x-ui.stat accent libelle="Mes classes" :valeur="$classesCount" :lien="route('enseignant.classes')"
               :aide="$elevesCount . ' élève' . ($elevesCount > 1 ? 's' : '') . ' au total'" />
    <x-ui.stat libelle="Notes à saisir" :valeur="$notesASaisirCount" :lien="route('enseignant.notes.index')"
               :ton="$notesASaisirCount ? 'attention' : 'bon'"
               :aide="$notesASaisirCount ? 'Évaluations passées sans notes' : 'Toutes vos notes sont saisies'" />
    <x-ui.stat libelle="Évaluations à venir" :valeur="$evaluationsAVenirCount" :lien="route('enseignant.evaluations.index')"
               :aide="$evaluationsAVenir->first() ? 'Prochaine : ' . $evaluationsAVenir->first()->date_evaluation->translatedFormat('l j F') : 'Aucune prévue'" />
    <x-ui.stat libelle="Absences aujourd'hui" :valeur="$absencesCount" :lien="route('enseignant.absences.index')"
               aide="Dans vos classes" />
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
    {{-- Cours du jour --}}
    <x-ui.carte titre="Mes cours aujourd'hui" :sous-titre="ucfirst(now()->translatedFormat('l j F'))" :lien="route('enseignant.emploi-du-temps')" lien-texte="Emploi du temps">
        @forelse($coursDuJour as $cours)
            <div class="flex items-center gap-4 border-l-4 py-2 pl-3 {{ $loop->first ? 'border-primary-600' : 'border-gray-200' }} {{ ! $loop->last ? 'mb-2' : '' }}">
                <div class="w-14 flex-shrink-0 text-sm">
                    <p class="font-semibold text-gray-900">{{ $heure($cours->heure_debut) }}</p>
                    <p class="text-xs text-gray-500">{{ $heure($cours->heure_fin) }}</p>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-gray-900">{{ $cours->matiere?->nom }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $cours->classe?->nom }}@if($cours->salle) · Salle {{ $cours->salle }}@endif</p>
                </div>
            </div>
        @empty
            <x-ui.vide titre="Pas de cours aujourd'hui" :texte="$emploiDuTemps->isEmpty() ? 'Votre emploi du temps n\'a pas encore été saisi par l\'école.' : 'Profitez-en pour préparer vos prochains cours.'" />
        @endforelse
    </x-ui.carte>

    {{-- Notes à saisir --}}
    <x-ui.carte titre="Notes à saisir" sous-titre="Évaluations passées sans aucune note">
        @forelse($notesASaisir as $evaluation)
            <div class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-gray-900">{{ $evaluation->nom }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $evaluation->classe?->nom }} · {{ $evaluation->date_evaluation->translatedFormat('d M') }}</p>
                </div>
                <x-ui.bouton genre="secondaire" taille="petit" :href="route('enseignant.notes.quick', $evaluation)">Saisir</x-ui.bouton>
            </div>
        @empty
            <x-ui.vide titre="Tout est à jour" texte="Chaque évaluation passée a ses notes." />
        @endforelse
    </x-ui.carte>

    {{-- Évaluations à venir --}}
    <x-ui.carte titre="Évaluations à venir" :lien="route('enseignant.evaluations.index')">
        @forelse($evaluationsAVenir as $evaluation)
            <div class="flex items-start gap-3 py-2 first:pt-0 last:pb-0">
                <div class="flex w-11 flex-shrink-0 flex-col items-center rounded-lg bg-gray-50 py-1 text-center">
                    <span class="text-[10px] font-medium uppercase text-gray-500">{{ $evaluation->date_evaluation->translatedFormat('M') }}</span>
                    <span class="text-base font-semibold leading-tight text-gray-900">{{ $evaluation->date_evaluation->format('d') }}</span>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-gray-900">{{ $evaluation->nom }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $evaluation->matiere?->nom }} · {{ $evaluation->classe?->nom }}</p>
                </div>
            </div>
        @empty
            <x-ui.vide titre="Aucune évaluation prévue">
                <x-ui.bouton genre="secondaire" taille="petit" icone="plus" :href="route('enseignant.evaluations.create')">Programmer</x-ui.bouton>
            </x-ui.vide>
        @endforelse
    </x-ui.carte>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
    {{-- Dernières notes --}}
    <x-ui.carte titre="Dernières notes saisies" :lien="route('enseignant.notes.index')">
        @forelse($dernieresNotes as $note)
            @php
                $sur20 = $note->note_sur_20;
                $couleur = $sur20 >= 14 ? 'vert' : ($sur20 >= $seuil ? 'primaire' : 'rouge');
            @endphp
            <div class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-gray-900">{{ $note->eleve?->nom_complet }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $note->evaluation?->matiere?->nom }} · {{ $note->evaluation?->nom }}</p>
                </div>
                <x-ui.badge :couleur="$couleur">{{ rtrim(rtrim(number_format($note->note, 2, ',', ''), '0'), ',') }} / {{ $note->evaluation?->bareme ?: 20 }}</x-ui.badge>
            </div>
        @empty
            <x-ui.vide titre="Aucune note pour l'instant" />
        @endforelse
    </x-ui.carte>

    {{-- Semaine --}}
    <x-ui.carte titre="Ma semaine" sous-titre="Cours prévus du lundi au samedi" class="lg:col-span-2" :lien="route('enseignant.emploi-du-temps')" lien-texte="Emploi du temps">
        @if($emploiDuTemps->isEmpty())
            <x-ui.vide titre="Emploi du temps non saisi" texte="L'école ajoutera vos créneaux ; ils apparaîtront ici." />
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-6">
                @foreach($jours as $numero => $jour)
                    @php $creneaux = $emploiDuTemps->where('jour', $numero); $aujourdhui = now()->dayOfWeekIso === $numero; @endphp
                    <div class="rounded-xl p-3 {{ $aujourdhui ? 'bg-primary-50 ring-1 ring-primary-200' : 'bg-gray-50' }}">
                        <p class="text-xs font-semibold {{ $aujourdhui ? 'text-primary-700' : 'text-gray-700' }}">{{ $jour }}</p>
                        @forelse($creneaux as $c)
                            <p class="mt-2 text-xs text-gray-900"><span class="font-medium">{{ $heure($c->heure_debut) }}</span> {{ $c->classe?->nom }}</p>
                            <p class="truncate text-[11px] text-gray-500">{{ $c->matiere?->nom }}</p>
                        @empty
                            <p class="mt-2 text-xs text-gray-400">Libre</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.carte>
</div>
@endsection
