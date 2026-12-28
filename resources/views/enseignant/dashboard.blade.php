@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('sous-titre', 'Bonjour ' . ($enseignant->prenom ?: $enseignant->nom) . ', voici votre journée et ce qui reste à faire.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.appel.create')">Faire l'appel</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('enseignant.evaluations.create')">Nouvelle évaluation</x-ui.bouton>
@endsection

@section('content')
@php
    $seuil = \App\Models\Etablissement::courant()->seuil_sur20;
    $jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi'];
    $heure = fn ($h) => substr((string) $h, 0, 5);
    $appelsFaits = $coursDuJour->where('etat', 'fait')->count();
    $appelsManquants = $coursDuJour->where('etat', 'manquant')->count();
@endphp

<div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-6">
    <x-ui.stat accent libelle="Mes classes" :valeur="$classesCount" :lien="route('enseignant.classes')"
               :aide="$elevesCount . ' élève' . ($elevesCount > 1 ? 's' : '') . ' au total'" />
    <x-ui.stat libelle="Notes à saisir" :valeur="$notesASaisirCount" :lien="route('enseignant.notes.index')"
               :ton="$notesASaisirCount ? 'attention' : 'bon'"
               :aide="$notesASaisirCount ? 'Évaluations passées sans notes' : 'Toutes vos notes sont saisies'" />
    <x-ui.stat libelle="Évaluations à venir" :valeur="$evaluationsAVenirCount" :lien="route('enseignant.evaluations.index')"
               :aide="$evaluationsAVenir->first() ? 'Prochaine : ' . $evaluationsAVenir->first()->date_evaluation->translatedFormat('l j F') : 'Aucune prévue'" />
    <x-ui.stat libelle="Appels aujourd'hui" :valeur="$coursDuJour->isEmpty() ? '–' : $appelsFaits . ' / ' . $coursDuJour->count()" :lien="route('enseignant.appel.create')"
               :ton="$appelsManquants ? 'attention' : null"
               :aide="$appelsManquants ? $appelsManquants . ' appel' . ($appelsManquants > 1 ? 's' : '') . ' en retard' : $absencesCount . ' absence' . ($absencesCount > 1 ? 's' : '') . ' aujourd\'hui dans vos classes'" />
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    {{-- Cours du jour --}}
    <x-ui.carte class="lg:col-span-2" titre="Mes cours aujourd'hui" :sous-titre="ucfirst(now()->translatedFormat('l j F'))" :lien="route('enseignant.emploi-du-temps')" lien-texte="Emploi du temps">
        @forelse($coursDuJour as $ligne)
            @php $cours = $ligne['cours']; @endphp
            <div class="flex items-center gap-3 border-l-4 py-2 pl-3 {{ $ligne['etat'] === 'en_cours' ? 'border-primary-600' : ($ligne['etat'] === 'fait' ? 'border-green-500' : ($ligne['etat'] === 'manquant' ? 'border-amber-400' : 'border-gray-200 dark:border-white/10')) }} {{ ! $loop->last ? 'mb-2' : '' }}">
                <div class="w-12 flex-shrink-0 text-sm">
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $ligne['debut'] }}</p>
                    <p class="text-xs text-gray-500">{{ $ligne['fin'] }}</p>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $cours->matiere?->nom }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $cours->classe?->nom }}@if($cours->salle) · Salle {{ $cours->salle }}@endif</p>
                    @if($ligne['etat'] === 'fait')
                        <x-ui.badge couleur="vert" class="mt-1">Appel fait</x-ui.badge>
                    @elseif($ligne['etat'] === 'a_venir')
                        <x-ui.badge couleur="gris" class="mt-1">À venir</x-ui.badge>
                    @elseif($ligne['lien'])
                        <x-ui.bouton :genre="$ligne['etat'] === 'en_cours' ? 'principal' : 'secondaire'" taille="petit" :href="$ligne['lien']" class="mt-1">Faire l'appel</x-ui.bouton>
                    @else
                        <x-ui.badge couleur="orange" class="mt-1">Appel à faire</x-ui.badge>
                    @endif
                </div>
            </div>
        @empty
            @if(! $anneeEnCours)
                <x-ui.vide titre="Pas d'année scolaire en cours" texte="L'année est terminée ou pas encore commencée : vos cours et vos appels reprendront avec la nouvelle année." />
            @else
            <x-ui.vide titre="Pas de cours aujourd'hui" :texte="$emploiDuTemps->isEmpty() ? 'Votre emploi du temps n\'a pas encore été saisi par l\'école.' : 'Profitez-en pour préparer vos prochains cours.'" />
            @endif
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
</div>

<x-ui.onglets cle="tableau-enseignant" class="mt-6" :onglets="['resultats' => 'Mes résultats', 'semaine' => 'Ma semaine']">
    <x-ui.panneau nom="resultats" premier class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Évolution --}}
        <x-ui.carte class="lg:col-span-2" titre="Moyenne de mes dernières évaluations" sous-titre="Sur 20 ; le pointillé marque la moyenne de passage" :lien="route('enseignant.evaluations.index')" lien-texte="Mes évaluations">
            @if($evolution->isEmpty())
                <x-ui.vide titre="Pas encore de notes cette année" texte="La courbe apparaîtra après vos premières évaluations notées." />
            @else
                <x-ui.courbe :donnees="$evolution->pluck('moyenne')->all()" :libelles="$evolution->pluck('libelle')->all()" :infos="$evolution->pluck('info')->all()"
                             :max="20" :seuil="$seuil" :format="fn ($v) => rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',')" />
            @endif
        </x-ui.carte>
        {{-- Répartition --}}
        <x-ui.carte titre="Répartition de mes notes" :sous-titre="$repartition['total'] . ' notes sur 20 cette année'">
            @if($repartition['total'] === 0)
                <x-ui.vide titre="Pas encore de notes" />
            @else
                <x-ui.barres :donnees="$repartition['donnees']" :couleurs="$repartition['couleurs']" hauteur="h-44" />
                <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>Sous la moyenne</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary-500"></span>Moyenne atteinte</span>
                </p>
            @endif
        </x-ui.carte>
        @if(count($moyennesClasses) > 1)
        {{-- Moyenne par classe --}}
        <x-ui.carte titre="Moyenne par classe" sous-titre="Vos évaluations ; le trait marque la moyenne de passage" :lien="route('enseignant.statistiques')" lien-texte="Statistiques">
            @if(empty($moyennesClasses))
                <x-ui.vide titre="Pas encore de notes" />
            @else
                <x-ui.lignes :donnees="$moyennesClasses" :max="20" :seuil="$seuil" :format="fn ($v) => \App\Support\Statistiques::note($v)" />
            @endif
        </x-ui.carte>
        @endif
        {{-- Dernières notes --}}
        <x-ui.carte :class="count($moyennesClasses) > 1 ? 'lg:col-span-2' : 'lg:col-span-3'" titre="Dernières notes saisies" :lien="route('enseignant.notes.index')">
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
    </x-ui.panneau>

    <x-ui.panneau nom="semaine" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Semaine --}}
        <x-ui.carte class="lg:col-span-2" titre="Ma semaine" sous-titre="Cours prévus du lundi au samedi" :lien="route('enseignant.emploi-du-temps')" lien-texte="Emploi du temps">
            @if($emploiDuTemps->isEmpty())
                <x-ui.vide titre="Emploi du temps non saisi" texte="L'école ajoutera vos créneaux ; ils apparaîtront ici." />
            @else
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach($jours as $numero => $jour)
                        @php $creneaux = $emploiDuTemps->where('jour', $numero); $aujourdhui = now()->dayOfWeekIso === $numero; @endphp
                        <div class="rounded-xl p-3 {{ $aujourdhui ? 'bg-primary-50 ring-1 ring-primary-200 dark:bg-primary-500/10 dark:ring-primary-500/30' : 'bg-gray-50 dark:bg-white/5' }}">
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
    </x-ui.panneau>
</x-ui.onglets>
@endsection
