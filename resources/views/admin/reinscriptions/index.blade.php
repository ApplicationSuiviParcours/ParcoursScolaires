@extends('layouts.app')

@php
    use App\Support\Ui;
    $nomDe = fn ($liste, $id) => optional($liste->firstWhere('id', $id))->nom;
    $couleurs = ['en_attente' => 'orange', 'confirmee' => 'vert', 'annulee' => 'gris'];
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'annee_scolaire_id' => request('annee_scolaire_id') ? 'Année : ' . $nomDe($anneesScolaires, request('annee_scolaire_id')) : null,
        'classe_id' => request('classe_id') ? 'Classe : ' . $nomDe($classes, request('classe_id')) : null,
        'statut' => request('statut') ? 'Statut : ' . ($statuts[request('statut')] ?? request('statut')) : null,
    ];
@endphp

@section('title', 'Réinscriptions')
@section('sous-titre', 'Le passage des élèves dans l\'année suivante. Une réinscription confirmée inscrit l\'élève dès que son année est active.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('admin.reinscriptions.create')">Nouvelle réinscription</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-3 gap-4">
    @foreach($statuts as $code => $libelle)
        <a href="{{ request()->fullUrlWithQuery(['statut' => $code, 'page' => null]) }}" class="block rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
            <x-ui.stat :libelle="$libelle" :valeur="$parStatut[$code] ?? 0" />
        </a>
    @endforeach
</div>

<x-ui.tableau :liste="$reinscriptions" :actifs="$actifs">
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
                    @foreach($statuts as $code => $libelle)<option value="{{ $code }}" @selected(request('statut') === $code)>{{ $libelle }}</option>@endforeach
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

    @foreach($reinscriptions as $r)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                @if($r->eleve)
                    <a href="{{ route('admin.reinscriptions.show', $r) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $r->eleve->nom }} {{ $r->eleve->prenom }}</a>
                    <p class="text-xs text-gray-500">{{ $r->eleve->matricule }}</p>
                @else <span class="text-gray-400">Élève supprimé</span> @endif
            </td>
            <td class="{{ Ui::TD }}">{{ $r->classe?->nom ?? '—' }}@if($r->est_redoublant) <x-ui.badge couleur="orange">redouble</x-ui.badge>@endif</td>
            <td class="{{ Ui::TD }} hidden md:table-cell">{{ $r->anneeScolaire?->nom ?? '—' }}</td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap lg:table-cell">{{ $r->date_reinscription?->format('d/m/Y') }}</td>
            <td class="{{ Ui::TD }}"><x-ui.badge :couleur="$couleurs[$r->statut] ?? 'gris'">{{ $statuts[$r->statut] ?? $r->statut }}</x-ui.badge></td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.reinscriptions.show', $r)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.reinscriptions.edit', $r)" icone="modifier" titre="Modifier" />
                <form method="POST" action="{{ route('admin.reinscriptions.destroy', $r) }}" class="inline" onsubmit="return confirm('Supprimer cette réinscription ?')">
                    @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                </form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune réinscription ne correspond' : 'Aucune réinscription'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'En fin d\'année, réinscrivez les élèves pour l\'année suivante.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.reinscriptions.create')">Nouvelle réinscription</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
