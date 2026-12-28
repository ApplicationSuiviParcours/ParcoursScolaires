@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
    $max = $ecole->note_max ?: 20;
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $echelle = fn ($sur20) => $nombre($sur20 * $max / 20);
    $nomDe = fn ($liste, $id) => optional($liste->firstWhere('id', $id))->nom;
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'statut' => ['publie' => 'Publiés', 'brouillon' => 'Brouillons'][request('statut')] ?? null,
        'classe_id' => request('classe_id') ? 'Classe : ' . $nomDe($classes, request('classe_id')) : null,
        'periode' => request('periode') ? 'Période : ' . request('periode') : null,
        'annee_scolaire_id' => request('annee_scolaire_id') ? 'Année : ' . $nomDe($anneeScolaires, request('annee_scolaire_id')) : null,
        'eleve_id' => request('eleve_id') ? 'Un élève' : null,
    ];
    $brouillons = $stats['total'] - $stats['publies'];
@endphp

@section('title', 'Bulletins')
@section('sous-titre', 'Générés à partir des notes, puis publiés : les familles ne voient que les bulletins publiés.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('admin.bulletins.generate', array_filter(request()->only(['classe_id', 'annee_scolaire_id', 'periode'])))">Générer des bulletins</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Bulletins" :valeur="$stats['total']" />
    <a href="{{ request()->fullUrlWithQuery(['statut' => 'brouillon', 'page' => null]) }}" class="block rounded-xl"><x-ui.stat libelle="À publier" :valeur="$brouillons" :aide="$brouillons ? 'invisibles pour les familles' : null" /></a>
    <x-ui.stat libelle="Moyenne générale" :valeur="$stats['total'] ? $echelle($stats['moyenne_generale']) . ' / ' . $max : '—'" />
    <x-ui.stat libelle="Au-dessus du seuil" :valeur="$stats['total'] ? round($stats['admis'] * 100 / $stats['total']) . ' %' : '—'" :aide="'moyenne ≥ ' . $nombre($ecole->seuil_passage) . ' / ' . $max" />
</div>

<x-ui.carte titre="Publier les bulletins d'une classe" sous-titre="Les parents sont prévenus à la publication. Dépublier remet les bulletins en brouillon." class="mb-6">
    <form method="POST" action="{{ route('admin.bulletins.publication-classe') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
        @csrf
        <x-ui.champ label="Classe" nom="pub_classe">
            <select id="pub_classe" name="classe_id" required class="{{ Ui::CHAMP }}"><option value="">Choisir…</option>
                @foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>{{ $c->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Période" nom="pub_periode">
            <select id="pub_periode" name="periode" required class="{{ Ui::CHAMP }}">
                @foreach($periodes as $p)<option @selected(request('periode') === $p)>{{ $p }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Année scolaire" nom="pub_annee">
            <select id="pub_annee" name="annee_scolaire_id" required class="{{ Ui::CHAMP }}">
                @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected(request('annee_scolaire_id', $anneeScolaires->firstWhere('active', true)?->id) == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
            </select>
        </x-ui.champ>
        <div class="flex gap-2">
            <x-ui.bouton type="submit" name="action" value="publier" class="flex-1 justify-center">Publier</x-ui.bouton>
            <x-ui.bouton genre="secondaire" type="submit" name="action" value="depublier" class="flex-1 justify-center">Dépublier</x-ui.bouton>
        </div>
    </form>
</x-ui.carte>

<x-ui.tableau :liste="$bulletins" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom ou matricule de l'élève…" />
        @if(request('eleve_id'))<input type="hidden" name="eleve_id" value="{{ request('eleve_id') }}">@endif
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1, 'eleve_id' => 1])))">
            <x-ui.champ label="Statut" nom="statut">
                <select id="statut" name="statut" class="{{ Ui::CHAMP }}"><option value="">Tous</option>
                    <option value="publie" @selected(request('statut') === 'publie')>Publiés</option><option value="brouillon" @selected(request('statut') === 'brouillon')>Brouillons</option>
                </select>
            </x-ui.champ>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.champ label="Classe" nom="classe_id">
                    <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                        @foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>{{ $c->nom }}</option>@endforeach
                    </select>
                </x-ui.champ>
                <x-ui.champ label="Période" nom="periode">
                    <select id="periode" name="periode" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                        @foreach($periodes as $p)<option @selected(request('periode') === $p)>{{ $p }}</option>@endforeach
                    </select>
                </x-ui.champ>
            </div>
            <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
                <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected(request('annee_scolaire_id') == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
                </select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Élève</th>
        <th class="{{ Ui::TH }}">Classe · période</th>
        <th class="{{ Ui::TH }} text-right">Moyenne</th>
        <th class="{{ Ui::TH }} hidden text-right md:table-cell">Rang</th>
        <th class="{{ Ui::TH }}">Statut</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($bulletins as $b)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                @if($b->eleve)
                    <a href="{{ route('admin.bulletins.show', $b) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $b->eleve->nom }} {{ $b->eleve->prenom }}</a>
                    <p class="text-xs text-gray-500">{{ $b->eleve->matricule }}</p>
                @else — @endif
            </td>
            <td class="{{ Ui::TD }}">{{ $b->classe?->nom ?? '—' }}<p class="text-xs text-gray-500">{{ $b->periode }} · {{ $b->anneeScolaire?->nom }}</p></td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums {{ $b->moyenne_generale < $ecole->seuil_sur20 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">{{ $echelle($b->moyenne_generale) }}</td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap text-right tabular-nums md:table-cell">{{ $b->rang ? $b->rang . ($b->effectif_classe ? ' / ' . $b->effectif_classe : '') : '—' }}</td>
            <td class="{{ Ui::TD }}">@if($b->isPublished())<x-ui.badge couleur="vert">Publié</x-ui.badge>@else<x-ui.badge>Brouillon</x-ui.badge>@endif</td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.bulletins.show', $b)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.bulletins.print', $b)" icone="imprimer" titre="Imprimer" target="_blank" />
                <form method="POST" action="{{ route('admin.bulletins.publication', $b) }}" class="inline">
                    @csrf @method('PATCH') <x-ui.action type="submit" :icone="$b->isPublished() ? 'depublier' : 'publier'" :titre="$b->isPublished() ? 'Repasser en brouillon' : 'Publier'" />
                </form>
                <x-ui.action :href="route('admin.bulletins.edit', $b)" icone="modifier" titre="Modifier" />
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucun bulletin ne correspond' : 'Aucun bulletin'" :texte="array_filter($actifs) ? 'Retirez un filtre, ou générez les bulletins de cette classe.' : 'En fin de période, générez les bulletins d\'une classe à partir des notes.'">
            <x-ui.bouton icone="plus" :href="route('admin.bulletins.generate', array_filter(request()->only(['classe_id', 'annee_scolaire_id', 'periode'])))">Générer des bulletins</x-ui.bouton>
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
