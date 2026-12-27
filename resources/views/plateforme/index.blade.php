@extends('layouts.app')

@section('title', 'Établissements')

@section('sous-titre', $total . ' établissement' . ($total > 1 ? 's' : '') . ', dont ' . $actifs . ' actif' . ($actifs > 1 ? 's' : '') . '.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('plateforme.etablissements.create')">Nouvel établissement</x-ui.bouton>
@endsection

@section('content')
<div class="space-y-4">
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat accent libelle="Établissements" :valeur="$total" :aide="$actifs . ' actif' . ($actifs > 1 ? 's' : '')" />
        <x-ui.stat libelle="Élèves inscrits" :valeur="number_format($totaux['inscrits'], 0, ',', ' ')" aide="Année active de chaque école" />
        <x-ui.stat libelle="Enseignants" :valeur="$totaux['enseignants']" :aide="$totaux['classes'] . ' classes'" />
        <x-ui.stat libelle="Taux de réussite" :valeur="$totaux['reussite'] === null ? '–' : $totaux['reussite'] . ' %'" aide="Moyenne des bulletins au seuil de passage" />
    </div>

    @if($sauvegarde['a_jour'])
        <x-ui.alerte type="succes">Dernière sauvegarde automatique : {{ $sauvegarde['date']->format('d/m/Y à H:i') }}.</x-ui.alerte>
    @else
        <x-ui.alerte type="erreur" :titre="$sauvegarde['date'] ? 'Dernière sauvegarde réussie : ' . $sauvegarde['date']->format('d/m/Y à H:i') . '.' : 'Aucune sauvegarde automatique pour le moment.'">
            {{ $sauvegarde['erreur'] ?: 'Vérifiez que la tâche planifiée est installée sur le serveur.' }}
        </x-ui.alerte>
    @endif

    <x-ui.carte serre>
        <x-slot:action>
            <form method="GET" class="flex w-full gap-2 sm:w-auto">
                <label for="q" class="sr-only">Rechercher</label>
                <input id="q" name="q" value="{{ $recherche }}" placeholder="Nom, sigle, ville ou préfixe" class="{{ \App\Support\Ui::CHAMP }} sm:w-72">
                <x-ui.bouton type="submit" genre="secondaire">Rechercher</x-ui.bouton>
            </form>
        </x-slot:action>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-gray-700">
            <thead class="border-y border-gray-100 bg-gray-50 text-xs font-medium uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-5 py-3">Établissement</th>
                    <th class="px-4 py-3">Année active</th>
                    <th class="px-4 py-3 text-right">Inscrits</th>
                    <th class="px-4 py-3 text-right">Enseignants</th>
                    <th class="px-4 py-3 text-right">Classes</th>
                    <th class="px-4 py-3 text-right">Réussite</th>
                    <th class="px-4 py-3">Abonnement</th>
                    <th class="px-4 py-3">État</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($etablissements as $etablissement)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3">
                            <a href="{{ route('plateforme.etablissements.show', $etablissement) }}" class="font-medium text-gray-900 hover:text-primary-700 hover:underline">{{ $etablissement->nom }}</a>
                            <p class="text-xs text-gray-500"><span class="font-mono">{{ $etablissement->prefixe_matricule }}</span>{{ collect([$etablissement->sigle, $etablissement->type_libelle, $etablissement->ville])->filter()->map(fn ($t) => ' · ' . $t)->implode('') }}</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $bilan[$etablissement->id]['annee'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $bilan[$etablissement->id]['inscrits'] }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $etablissement->enseignants_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $etablissement->classes_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $bilan[$etablissement->id]['reussite'] === null ? '—' : $bilan[$etablissement->id]['reussite'] . ' %' }}</td>
                        <td class="px-4 py-3">@include('plateforme._abonnement-etat', ['s' => $abonnements[$etablissement->id]])</td>
                        <td class="px-4 py-3">@include('plateforme.etat', ['actif' => $etablissement->actif])</td>
                        <td class="px-5 py-3 text-right"><x-ui.bouton genre="secondaire" taille="petit" :href="route('plateforme.etablissements.edit', $etablissement)">Modifier</x-ui.bouton></td>
                    </tr>
                @empty
                    <tr><td colspan="9"><x-ui.vide titre="Aucun établissement" texte="Aucune école ne correspond à cette recherche." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </x-ui.carte>

    {{ $etablissements->links() }}
</div>
@endsection
