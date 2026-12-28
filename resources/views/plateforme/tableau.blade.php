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
@php $nbATraiter = $aSurveiller->count() + $sansAnnee->count() + $demandesEnAttente; @endphp
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <x-ui.carte class="lg:col-span-2" titre="À traiter" :sous-titre="$nbATraiter ? $nbATraiter . ($nbATraiter > 1 ? ' points demandent' : ' point demande') . ' votre attention' : 'Rien en attente'">
        @if($nbATraiter === 0)
            <x-ui.vide titre="Tout est en ordre" texte="Abonnements, années scolaires et demandes de démo sont à jour." />
        @else
            <ul class="-my-2 divide-y divide-gray-100 dark:divide-white/5">
                @foreach($aSurveiller as $e)
                    <li><a href="{{ route('plateforme.etablissements.show', $e) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-3 hover:bg-gray-50 dark:hover:bg-white/5">
                        <span class="min-w-0"><span class="block truncate text-sm font-medium text-gray-900 dark:text-white">{{ $e->nom }}</span>
                            <span class="block text-xs text-gray-500">Abonnement{{ $situations[$e->id]['fin'] ? ' · fin le ' . $situations[$e->id]['fin']->format('d/m/Y') : '' }}</span></span>
                        <x-ui.badge :couleur="$situations[$e->id]['etat'] === 'bientot' ? 'orange' : 'rouge'" class="flex-shrink-0">{{ \App\Services\AbonnementService::ETATS[$situations[$e->id]['etat']] }}</x-ui.badge>
                    </a></li>
                @endforeach
                @foreach($sansAnnee as $ligne)
                    <li><a href="{{ route('plateforme.etablissements.show', $ligne['etablissement']) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-3 hover:bg-gray-50 dark:hover:bg-white/5">
                        <span class="min-w-0"><span class="block truncate text-sm font-medium text-gray-900 dark:text-white">{{ $ligne['etablissement']->nom }}</span>
                            <span class="block text-xs text-gray-500">{{ $ligne['raison'] }}</span></span>
                        <x-ui.badge couleur="orange" class="flex-shrink-0">Année à créer</x-ui.badge>
                    </a></li>
                @endforeach
                @if($demandesEnAttente)
                    <li><a href="{{ route('plateforme.demandes') }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-3 hover:bg-gray-50 dark:hover:bg-white/5">
                        <span class="min-w-0"><span class="block text-sm font-medium text-gray-900 dark:text-white">Demandes de démo</span>
                            <span class="block truncate text-xs text-gray-500">{{ $demandes->whereNull('traitee_le')->pluck('ecole')->implode(', ') }}</span></span>
                        <x-ui.badge couleur="orange" class="flex-shrink-0">{{ $demandesEnAttente }} à traiter</x-ui.badge>
                    </a></li>
                @endif
            </ul>
        @endif
    </x-ui.carte>

    <x-ui.carte titre="Abonnements" sous-titre="Écoles actives" :lien="route('plateforme.formules')" lien-texte="Formules">
        <x-ui.anneau :parts="$abonnementsEtats" :centre="$actives" legende="écoles" />
    </x-ui.carte>
</div>

{{-- Activité --}}
<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
    <x-ui.carte class="lg:col-span-2" titre="Revenus des abonnements" :sous-titre="'Abonnements enregistrés sur douze mois, en ' . config('abonnement.monnaie')">
        @if(collect($revenusMois)->filter()->isEmpty())
            <x-ui.vide titre="Aucun abonnement payé sur douze mois" texte="La courbe se remplira avec les abonnements enregistrés." />
        @else
            <x-ui.courbe :donnees="$revenusMois" :format="fn ($v) => \App\Support\Statistiques::court($v)" :actif="count($revenusMois) - 1" />
            <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Total : <span class="font-semibold text-gray-900 dark:text-white">{{ $prix(array_sum($revenusMois)) }}</span></p>
        @endif
    </x-ui.carte>

    <x-ui.carte titre="Dernières actions" sous-titre="Toutes les écoles" :lien="route('plateforme.journal')" lien-texte="Journal">
        @forelse($journal as $l)
            <div class="py-2 first:pt-0 last:pb-0">
                <p class="truncate text-sm text-gray-900 dark:text-white"><span class="font-medium {{ in_array($l->action, ['suppression', 'annulation'], true) ? 'text-red-700 dark:text-red-400' : '' }}">{{ $l->action_libelle }}</span> · {{ $l->objet }}</p>
                <p class="truncate text-xs text-gray-500">{{ $l->etablissement ? ($l->etablissement->sigle ?: $l->etablissement->nom) . ' · ' : '' }}{{ $l->created_at->translatedFormat('d M à H:i') }}</p>
            </div>
        @empty
            <x-ui.vide titre="Aucune action enregistrée" />
        @endforelse
    </x-ui.carte>
</div>
@endsection
