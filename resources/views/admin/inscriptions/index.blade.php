@extends('layouts.app')

@php
    use App\Support\Ui;
    $nomDe = fn ($liste, $id) => optional($liste->firstWhere('id', $id))->nom;
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'classe_id' => request('classe_id') ? 'Classe : ' . $nomDe($classes, request('classe_id')) : null,
        'annee_scolaire_id' => request('annee_scolaire_id') ? 'Année : ' . $nomDe($anneesScolaires, request('annee_scolaire_id')) : null,
        'statut' => request()->filled('statut') ? (request('statut') === '1' ? 'Actives' : 'Closes ou en attente') : null,
    ];
@endphp

@section('title', 'Inscriptions')
@section('sous-titre', 'Chaque inscription place un élève dans une classe pour une année scolaire.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('admin.inscriptions.create')">Nouvelle inscription</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3">
    @if($stats['annee_nom'])<x-ui.stat :libelle="'Inscrits en ' . $stats['annee_nom']" :valeur="$stats['annee_active']" />@endif
    <x-ui.stat libelle="Inscriptions actives" :valeur="$stats['actives']" aide="toutes années" />
    <x-ui.stat libelle="Closes ou en attente" :valeur="$stats['total'] - $stats['actives']" />
</div>

<x-ui.tableau :liste="$inscriptions" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom ou matricule de l'élève…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
            <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
                <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($anneesScolaires as $a)<option value="{{ $a->id }}" @selected(request('annee_scolaire_id') == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
                </select>
            </x-ui.champ>
            <x-ui.champ label="Classe" nom="classe_id">
                <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>{{ $c->nom }}</option>@endforeach
                </select>
            </x-ui.champ>
            <x-ui.champ label="Statut" nom="statut">
                <select id="statut" name="statut" class="{{ Ui::CHAMP }}"><option value="">Tous</option>
                    <option value="1" @selected(request('statut') === '1')>Actives</option>
                    <option value="0" @selected(request('statut') === '0')>Closes ou en attente</option>
                </select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Élève</th>
        <th class="{{ Ui::TH }}">Classe</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Année</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Date</th>
        <th class="{{ Ui::TH }}">Statut</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($inscriptions as $inscription)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                @if($inscription->eleve)
                    <a href="{{ route('admin.eleves.show', $inscription->eleve) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $inscription->eleve->nom }} {{ $inscription->eleve->prenom }}</a>
                    <p class="text-xs text-gray-500">{{ $inscription->eleve->matricule }}</p>
                @else <span class="text-gray-400">Élève supprimé</span> @endif
            </td>
            <td class="{{ Ui::TD }}">{{ $inscription->classe?->nom ?? '—' }}</td>
            <td class="{{ Ui::TD }} hidden md:table-cell">{{ $inscription->anneeScolaire?->nom ?? '—' }}</td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap lg:table-cell">{{ $inscription->date_inscription?->format('d/m/Y') }}</td>
            <td class="{{ Ui::TD }}">
                <div class="flex flex-wrap gap-1">
                    @if($inscription->estActive())<x-ui.badge couleur="vert">Active</x-ui.badge>@else<x-ui.badge>Close</x-ui.badge>@endif
                    @if($inscription->decision_libelle)<x-ui.badge couleur="primaire">{{ $inscription->decision_libelle }}</x-ui.badge>@endif
                </div>
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.inscriptions.show', $inscription)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.inscriptions.edit', $inscription)" icone="modifier" titre="Modifier" />
                <form method="POST" action="{{ route('admin.inscriptions.destroy', $inscription) }}" class="inline" onsubmit="return confirm('Supprimer cette inscription ? L\'élève ne sera plus dans cette classe.')">
                    @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                </form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune inscription ne correspond' : 'Aucune inscription'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Inscrivez vos élèves dans leurs classes.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.inscriptions.create')">Nouvelle inscription</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
