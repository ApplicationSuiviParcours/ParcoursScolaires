@extends('layouts.app')

@php
    use App\Support\Ui;
    $nomDe = fn ($liste, $id, $champ = 'nom') => optional($liste->firstWhere('id', $id))->{$champ};
    $ens = $enseignants->firstWhere('id', $enseignant_id);
    $actifs = [
        'search' => $search ? 'Recherche : « ' . $search . ' »' : null,
        'enseignant_id' => $ens ? 'Enseignant : ' . $ens->prenom . ' ' . $ens->nom : null,
        'classe_id' => $classe_id ? 'Classe : ' . $nomDe($classes, $classe_id) : null,
        'matiere_id' => $matiere_id ? 'Matière : ' . $nomDe($matieres, $matiere_id) : null,
        'annee_scolaire_id' => $annee_scolaire_id ? 'Année : ' . $nomDe($anneeScolaires, $annee_scolaire_id) : null,
    ];
@endphp

@section('title', 'Affectations aux classes')
@section('sous-titre', 'Qui enseigne quelle matière dans quelle classe. Un enseignant ne voit que ses affectations.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('admin.enseignant_matiere_classes.create')">Nouvelle affectation</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Affectations" :valeur="$stats['total']" />
    <x-ui.stat libelle="Enseignants affectés" :valeur="$stats['total_enseignants']" :aide="'sur ' . $enseignants->count()" />
    <x-ui.stat libelle="Classes couvertes" :valeur="$stats['total_classes']" :aide="'sur ' . $classes->count()" />
    <x-ui.stat libelle="Matières couvertes" :valeur="$stats['total_matieres']" :aide="'sur ' . $matieres->count()" />
</div>

<x-ui.tableau :liste="$affectations" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Enseignant, matière, classe…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
            <x-ui.champ label="Enseignant" nom="enseignant_id">
                <select id="enseignant_id" name="enseignant_id" class="{{ Ui::CHAMP }}"><option value="">Tous</option>
                    @foreach($enseignants as $e)<option value="{{ $e->id }}" @selected($enseignant_id == $e->id)>{{ $e->nom }} {{ $e->prenom }}</option>@endforeach
                </select>
            </x-ui.champ>
            <x-ui.champ label="Classe" nom="classe_id">
                <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}" @selected($classe_id == $c->id)>{{ $c->nom }}</option>@endforeach
                </select>
            </x-ui.champ>
            <x-ui.champ label="Matière" nom="matiere_id">
                <select id="matiere_id" name="matiere_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($matieres as $m)<option value="{{ $m->id }}" @selected($matiere_id == $m->id)>{{ $m->nom }}</option>@endforeach
                </select>
            </x-ui.champ>
            <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
                <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected($annee_scolaire_id == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
                </select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Enseignant</th>
        <th class="{{ Ui::TH }}">Matière</th>
        <th class="{{ Ui::TH }}">Classe</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Année</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($affectations as $a)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                @if($a->enseignant)
                    <a href="{{ route('admin.enseignants.show', $a->enseignant) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $a->enseignant->prenom }} {{ $a->enseignant->nom }}</a>
                    <p class="text-xs text-gray-500">{{ $a->enseignant->matricule }}</p>
                @else — @endif
            </td>
            <td class="{{ Ui::TD }}">{{ $a->matiere?->nom ?? '—' }}</td>
            <td class="{{ Ui::TD }}">@if($a->classe)<a href="{{ route('admin.classes.show', $a->classe) }}" class="hover:text-primary-700 dark:hover:text-primary-300">{{ $a->classe->nom }}</a>@else — @endif</td>
            <td class="{{ Ui::TD }} hidden md:table-cell">
                {{ $a->anneeScolaire?->nom ?? '—' }}
                @if($a->anneeScolaire?->active)<x-ui.badge couleur="vert">active</x-ui.badge>@endif
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.enseignant_matiere_classes.edit', $a)" icone="modifier" titre="Modifier" />
                <form method="POST" action="{{ route('admin.enseignant_matiere_classes.destroy', $a) }}" class="inline" onsubmit="return confirm('Retirer cette affectation ? L\'enseignant ne pourra plus faire l\'appel ni saisir de notes pour cette matière dans cette classe.')">
                    @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Retirer" danger />
                </form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune affectation ne correspond' : 'Aucune affectation'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Affectez chaque enseignant à ses classes et matières pour qu\'il puisse travailler.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.enseignant_matiere_classes.create')">Nouvelle affectation</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
