@extends('layouts.app')

@php
    use App\Support\Ui;
    $classeFiltre = $classes->firstWhere('id', (int) request('classe_id'));
    $anneeFiltre = $anneesScolaires->firstWhere('id', (int) request('annee_scolaire_id'));
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'classe_id' => $classeFiltre ? 'Classe : ' . $classeFiltre->nom : null,
        'annee_scolaire_id' => $anneeFiltre ? 'Année : ' . $anneeFiltre->nom : null,
        'statut' => request()->filled('statut') ? (request('statut') ? 'Actifs' : 'Inactifs') : null,
        'genre' => request('genre') ? (request('genre') === 'm' ? 'Garçons' : 'Filles') : null,
    ];
    $nbFiltres = count(array_filter(array_diff_key($actifs, ['search' => 1])));
    $pourcent = fn ($n) => $stats['total'] ? round(100 * $n / $stats['total']) . ' %' : '—';
@endphp

@section('title', 'Élèves')
@section('sous-titre', 'Tous les élèves de l\'établissement, avec leur classe actuelle.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.export.excel', request()->query())">Excel</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.exports.pdf', request()->query())">PDF</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('admin.eleves.create')">Nouvel élève</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Élèves" :valeur="$stats['total']" :aide="$stats['avec_compte'] . ' avec un compte'" />
    <x-ui.stat libelle="Actifs" :valeur="$stats['actifs']" :aide="$stats['inactifs'] . ' inactif(s)'" :lien="route('admin.eleves.index', ['statut' => 1])" />
    <x-ui.stat libelle="Garçons" :valeur="$stats['garcons']" :aide="$pourcent($stats['garcons'])" />
    <x-ui.stat libelle="Filles" :valeur="$stats['filles']" :aide="$pourcent($stats['filles'])" />
</div>

<x-ui.tableau :liste="$eleves" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom, matricule, téléphone…" />
        <div class="flex items-center gap-2">
            <x-ui.filtres :actifs="$nbFiltres">
                <x-ui.champ label="Classe" nom="classe_id">
                    <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}">
                        <option value="">Toutes</option>
                        @foreach($classes->sortBy('nom') as $classe)<option value="{{ $classe->id }}" @selected(request('classe_id') == $classe->id)>{{ $classe->nom }}{{ $classe->anneeScolaire ? ' · ' . $classe->anneeScolaire->nom : '' }}</option>@endforeach
                    </select>
                </x-ui.champ>
                <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
                    <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}">
                        <option value="">Toutes</option>
                        @foreach($anneesScolaires as $annee)<option value="{{ $annee->id }}" @selected(request('annee_scolaire_id') == $annee->id)>{{ $annee->nom }}</option>@endforeach
                    </select>
                </x-ui.champ>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.champ label="Statut" nom="statut">
                        <select id="statut" name="statut" class="{{ Ui::CHAMP }}">
                            <option value="">Tous</option>
                            <option value="1" @selected(request('statut') === '1')>Actifs</option>
                            <option value="0" @selected(request('statut') === '0')>Inactifs</option>
                        </select>
                    </x-ui.champ>
                    <x-ui.champ label="Genre" nom="genre">
                        <select id="genre" name="genre" class="{{ Ui::CHAMP }}">
                            <option value="">Tous</option>
                            <option value="m" @selected(request('genre') === 'm')>Garçons</option>
                            <option value="f" @selected(request('genre') === 'f')>Filles</option>
                        </select>
                    </x-ui.champ>
                </div>
            </x-ui.filtres>
        </div>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Élève</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Matricule</th>
        <th class="{{ Ui::TH }}">Classe</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Contact</th>
        <th class="{{ Ui::TH }} hidden sm:table-cell">Statut</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($eleves as $eleve)
        @php $classeActuelle = $eleve->inscriptions->first()?->classe; @endphp
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                <div class="flex items-center gap-3">
                    @if($eleve->photo)
                        <img class="h-9 w-9 shrink-0 rounded-full object-cover" src="{{ Storage::url($eleve->photo) }}" alt="">
                    @else
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300" aria-hidden="true">{{ mb_strtoupper(mb_substr($eleve->prenom, 0, 1) . mb_substr($eleve->nom, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0">
                        <a href="{{ route('admin.eleves.show', $eleve) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $eleve->nom }} {{ $eleve->prenom }}</a>
                        <p class="text-xs text-gray-500">{{ $eleve->genre === 'f' ? 'Fille' : 'Garçon' }}<span class="md:hidden"> · {{ $eleve->matricule }}</span></p>
                    </div>
                </div>
            </td>
            <td class="{{ Ui::TD }} hidden md:table-cell"><span class="font-mono text-xs text-gray-600 dark:text-gray-400">{{ $eleve->matricule }}</span></td>
            <td class="{{ Ui::TD }}">
                @if($classeActuelle)<x-ui.badge couleur="primaire">{{ $classeActuelle->nom }}</x-ui.badge>@else<span class="text-gray-400">Non inscrit</span>@endif
            </td>
            <td class="{{ Ui::TD }} hidden lg:table-cell">
                <p class="text-gray-700 dark:text-gray-300">{{ $eleve->telephone ?: '—' }}</p>
                <p class="max-w-[14rem] truncate text-xs text-gray-500" title="{{ $eleve->email }}">{{ $eleve->email }}</p>
            </td>
            <td class="{{ Ui::TD }} hidden sm:table-cell">
                @if($eleve->statut)<x-ui.badge couleur="vert">Actif</x-ui.badge>@else<x-ui.badge couleur="gris">Inactif</x-ui.badge>@endif
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.eleves.show', $eleve)" icone="voir" titre="Voir la fiche" />
                <x-ui.action :href="route('admin.eleves.parcours', $eleve)" icone="parcours" titre="Parcours scolaire" />
                <x-ui.action :href="route('admin.eleves.edit', $eleve)" icone="modifier" titre="Modifier" />
                <form method="POST" action="{{ route('admin.eleves.destroy', $eleve) }}" class="inline" onsubmit="return confirm('Supprimer {{ e(addslashes($eleve->prenom . ' ' . $eleve->nom)) }} ? Cette action est définitive.')">
                    @csrf @method('DELETE')
                    <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                </form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucun élève ne correspond' : 'Aucun élève pour le moment'" :texte="array_filter($actifs) ? 'Modifiez la recherche ou retirez un filtre.' : 'Ajoutez votre premier élève : son compte de connexion est créé en même temps.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.eleves.create')">Nouvel élève</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
