@extends('layouts.app')

@php
    use App\Support\Ui;
    $anneeFiltre = $anneesScolaires->firstWhere('id', (int) request('annee_scolaire_id'));
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'niveau' => request('niveau') ? 'Niveau : ' . request('niveau') : null,
        'annee_scolaire_id' => $anneeFiltre ? 'Année : ' . $anneeFiltre->nom : null,
    ];
@endphp

@section('title', 'Classes')
@section('sous-titre', 'Les classes de chaque année, avec leur remplissage.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.classes.exports.excel', request()->query())">Excel</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.classes.exports.pdf', request()->query())">PDF</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('admin.classes.create')">Nouvelle classe</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
    <x-ui.stat libelle="Classes" :valeur="$classes->total()" :aide="$anneeScolaire ? 'année active : ' . $anneeScolaire->nom : null" />
    <x-ui.stat libelle="Élèves inscrits" :valeur="$totalEleves" aide="dans les classes affichées" />
    <x-ui.stat libelle="Remplissage" :valeur="$tauxOccupationGlobal . ' %'" :aide="$totalEleves . ' / ' . $totalCapacite . ' places'" :ton="$tauxOccupationGlobal > 95 ? 'alerte' : null" />
</div>

<x-ui.tableau :liste="$classes" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom, niveau, série…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
            <x-ui.champ label="Niveau" nom="niveau">
                <select id="niveau" name="niveau" class="{{ Ui::CHAMP }}">
                    <option value="">Tous</option>
                    @foreach(\App\Models\Classe::NIVEAUX as $n)<option @selected(request('niveau') === $n)>{{ $n }}</option>@endforeach
                </select>
            </x-ui.champ>
            <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
                <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}">
                    <option value="">Toutes</option>
                    @foreach($anneesScolaires as $a)<option value="{{ $a->id }}" @selected(request('annee_scolaire_id') == $a->id)>{{ $a->nom }}</option>@endforeach
                </select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Classe</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Année</th>
        <th class="{{ Ui::TH }}">Remplissage</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($classes as $classe)
        @php $taux = $classe->capacite ? min(100, round(100 * $classe->eleves_count / $classe->capacite)) : 0; @endphp
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                <a href="{{ route('admin.classes.show', $classe) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $classe->nom }}</a>
                <p class="text-xs text-gray-500">{{ $classe->niveau }}{{ $classe->serie ? ' · série ' . $classe->serie : '' }}</p>
            </td>
            <td class="{{ Ui::TD }} hidden md:table-cell">
                {{ $classe->anneeScolaire?->nom ?? '—' }}
                @if($classe->anneeScolaire?->active) <x-ui.badge couleur="vert" class="ml-1">Active</x-ui.badge>@endif
            </td>
            <td class="{{ Ui::TD }} w-64">
                <div class="flex items-center gap-3">
                    <div class="h-2 flex-1 rounded-full bg-gray-100 dark:bg-white/10" aria-hidden="true"><div class="h-2 rounded-full {{ $taux >= 100 ? 'bg-red-500' : ($taux >= 90 ? 'bg-amber-500' : 'bg-primary-500') }}" style="width: {{ $taux }}%"></div></div>
                    <span class="w-14 text-right text-xs tabular-nums text-gray-600 dark:text-gray-400">{{ $classe->eleves_count }} / {{ $classe->capacite }}</span>
                </div>
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.classes.show', $classe)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.classes.pdf', $classe)" icone="pdf" titre="Fiche PDF" />
                <x-ui.action :href="route('admin.classes.edit', $classe)" icone="modifier" titre="Modifier" />
                @unless($classe->eleves_count)
                    <form method="POST" action="{{ route('admin.classes.destroy', $classe) }}" class="inline" onsubmit="return confirm('Supprimer la classe {{ e(addslashes($classe->nom)) }} ?')">
                        @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                    </form>
                @endunless
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune classe ne correspond' : 'Aucune classe'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Créez les classes de l\'année avant d\'inscrire les élèves.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.classes.create')">Nouvelle classe</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
