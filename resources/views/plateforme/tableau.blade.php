@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('sous-titre', 'Toute la plateforme en un coup d\'œil, et les écoles qui demandent une action.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('plateforme.etablissements.index')">Établissements</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('plateforme.etablissements.create')">Nouvel établissement</x-ui.bouton>
@endsection

@section('content')
@php
    $prix = fn ($v) => \App\Models\Abonnement::prix((int) $v);
@endphp

@unless($sauvegarde['a_jour'])
    <x-ui.alerte type="erreur" class="mb-6" :titre="$sauvegarde['date'] ? 'Dernière sauvegarde réussie : ' . $sauvegarde['date']->format('d/m/Y à H:i') . '.' : 'Aucune sauvegarde automatique pour le moment.'">
        {{ $sauvegarde['erreur'] ?: 'Vérifiez que la tâche planifiée est installée sur le serveur.' }}
    </x-ui.alerte>
@endunless

{{-- Chiffres clés --}}
<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    <x-ui.stat accent libelle="Écoles actives" :valeur="$actives" :lien="route('plateforme.etablissements.index')"
               :aide="$total . ' établissement' . ($total > 1 ? 's' : '') . ' au total'" />
    <x-ui.stat libelle="Élèves inscrits" :valeur="number_format($totaux['inscrits'], 0, ',', ' ')" aide="Année active de chaque école" />
    <x-ui.stat libelle="Enseignants" :valeur="number_format($totaux['enseignants'], 0, ',', ' ')" :aide="$totaux['classes'] . ' classes'" />
    <x-ui.stat libelle="Taux de réussite" :valeur="$totaux['reussite'] === null ? '–' : $totaux['reussite'] . ' %'" aide="Élèves au seuil de passage (bulletins)" />
</div>

{{-- Ce qui demande une action --}}
<div class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-4">
    <x-ui.carte titre="Abonnements" sous-titre="Écoles actives" :lien="route('plateforme.formules')" lien-texte="Formules">
        <x-ui.anneau :parts="$abonnementsEtats" :centre="$actives" legende="écoles" />
    </x-ui.carte>

    <x-ui.carte titre="Abonnements à suivre" sous-titre="Se terminent bientôt ou sont terminés">
        @forelse($aSurveiller as $e)
            <a href="{{ route('plateforme.etablissements.show', $e) }}" class="-mx-2 block rounded-lg px-2 py-2 hover:bg-gray-50 dark:hover:bg-white/5">
                <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $e->nom }}</p>
                <div class="mt-1">@include('plateforme._abonnement-etat', ['s' => $situations[$e->id]])</div>
            </a>
        @empty
            <x-ui.vide titre="Rien à suivre" texte="Aucun abonnement ne se termine dans les 30 jours." />
        @endforelse
    </x-ui.carte>

    <x-ui.carte titre="Année scolaire à créer" sous-titre="Écoles sans année en cours">
        @forelse($sansAnnee as $ligne)
            <a href="{{ route('plateforme.etablissements.show', $ligne['etablissement']) }}" class="-mx-2 block rounded-lg px-2 py-2 hover:bg-gray-50 dark:hover:bg-white/5">
                <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $ligne['etablissement']->nom }}</p>
                <p class="text-xs text-amber-700 dark:text-amber-400">{{ $ligne['raison'] }}</p>
            </a>
        @empty
            <x-ui.vide titre="Tout est en ordre" texte="Chaque école a son année en cours." />
        @endforelse
    </x-ui.carte>

    <x-ui.carte titre="Demandes de démo" :sous-titre="$demandesEnAttente ? $demandesEnAttente . ' en attente de réponse' : 'Aucune en attente'" :lien="route('plateforme.demandes')">
        @forelse($demandes as $d)
            <div class="flex items-start justify-between gap-3 py-2 first:pt-0 last:pb-0">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $d->ecole }}</p>
                    <p class="truncate text-xs text-gray-500">{{ collect([$d->ville, $d->pays])->filter()->implode(', ') }} · {{ $d->created_at->translatedFormat('d M') }}</p>
                </div>
                <x-ui.badge :couleur="$d->traitee_le ? 'gris' : 'orange'" class="flex-shrink-0">{{ $d->traitee_le ? 'Traitée' : 'À traiter' }}</x-ui.badge>
            </div>
        @empty
            <x-ui.vide titre="Aucune demande" texte="Les demandes du formulaire du site arriveront ici." />
        @endforelse
    </x-ui.carte>
</div>

{{-- Activité --}}
<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <x-ui.carte titre="Revenus des abonnements" :sous-titre="'Abonnements enregistrés sur douze mois, en ' . config('abonnement.monnaie')">
        @if(collect($revenusMois)->filter()->isEmpty())
            <x-ui.vide titre="Aucun abonnement payé sur douze mois" texte="La courbe se remplira avec les abonnements enregistrés." />
        @else
            <x-ui.courbe :donnees="$revenusMois" :format="fn ($v) => \App\Support\Statistiques::court($v)" :actif="count($revenusMois) - 1" />
            <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Total : <span class="font-semibold text-gray-900 dark:text-white">{{ $prix(array_sum($revenusMois)) }}</span></p>
        @endif
    </x-ui.carte>

    <x-ui.carte titre="Élèves par école" sous-titre="Inscrits sur l'année active" :lien="route('plateforme.etablissements.index')" lien-texte="Établissements">
        @if(empty($elevesParEcole))
            <x-ui.vide titre="Aucun élève inscrit" />
        @else
            <x-ui.lignes :donnees="$elevesParEcole" />
        @endif
    </x-ui.carte>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <x-ui.carte titre="Nouvelles écoles" sous-titre="Établissements créés chaque mois">
        <x-ui.barres :donnees="$nouvellesEcoles" :actif="count($nouvellesEcoles) - 1" hauteur="h-36" class="!gap-1 sm:!gap-2" />
    </x-ui.carte>

    <x-ui.carte titre="Dernières actions" sous-titre="Journal de toutes les écoles" :lien="route('plateforme.journal')" lien-texte="Journal">
        @forelse($journal as $l)
            <div class="flex items-start gap-3 py-2 first:pt-0 last:pb-0">
                <span class="mt-1.5 h-2 w-2 flex-shrink-0 rounded-full {{ in_array($l->action, ['suppression', 'annulation'], true) ? 'bg-red-500' : 'bg-primary-500' }}"></span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm text-gray-900 dark:text-white"><span class="font-medium">{{ $l->action_libelle }}</span> · {{ $l->description ?: $l->objet }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $l->auteur }}@if($l->etablissement) · {{ $l->etablissement->sigle ?: $l->etablissement->nom }}@endif · {{ $l->created_at->translatedFormat('d M à H:i') }}</p>
                </div>
            </div>
        @empty
            <x-ui.vide titre="Aucune action enregistrée" />
        @endforelse
    </x-ui.carte>
</div>
@endsection
